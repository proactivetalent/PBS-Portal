<?php

namespace App\Console\Commands;

use App\Models\DepCatsPermits;
use App\Models\DobNowFacadeFilings;
use App\Models\DobNowSafetyBoiler;
use App\Models\OtherInspections;
use App\Notifications\ReminderNotification;
use App\UserReminderSettings;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Daily compliance reminders (boilers, facades, member's own inspections).
 *
 * 2026-12 fixes:
 *  - Reminder dates no longer drift: each offset is measured from today
 *    (the old code added offsets cumulatively to the same date object).
 *  - DOB boiler: uses each boiler's LATEST inspection; a boiler already
 *    inspected this year is no longer reminded.
 *  - Facade "expired": only the latest filing per building counts, so old
 *    superseded filings stop triggering monthly reminders.
 *  - DEP "expired": skipped when the building has a current permit issued on
 *    or after the expired one's expiration date (it was renewed).
 *  - Member reminder settings respected: "app" = portal only, no email.
 *    Members with no saved setting keep getting reminders as before.
 *    Per-agency flags are ignored until the settings screen offers them
 *    (config alerts.respect_agency_flags).
 *  - One reminder per member per item per day; capped per member per run.
 *  - --dry-run lists what would be sent and sends nothing.
 */
class SendReminders extends Command
{
    protected $signature = 'send:reminders {--dry-run : List reminders without sending}';
    protected $description = 'Send Reminders';

    const MAX_PER_USER_PER_RUN = 15;

    protected array $sentKeys = [];
    protected array $perUser = [];
    protected $settings;
    protected int $count = 0;

    public function handle()
    {
        $today = CarbonImmutable::now()->startOfDay();
        $this->settings = UserReminderSettings::all()->keyBy('user_id');

        // DOB BOILER: on four dates a year, boilers whose latest inspection is before this year.
        if (in_array($today->format('m-d'), ['06-30', '09-30', '11-30', '12-15'], true)) {
            $latest = DobNowSafetyBoiler::distinctOn('boiler_id,inspection_type')
                ->orderBy('boiler_id')->orderBy('inspection_type')
                ->orderByRaw("TO_DATE(inspection_date::text,'MM/DD/YYYY HH24:MI:SS') DESC")
                ->get();
            foreach ($latest as $boiler) {
                $year = $this->year($boiler->inspection_date, 'm/d/Y H:i:s');
                if ($year !== null && $year < (int) $today->format('Y')) {
                    $this->remind($boiler, 'inspections', false);
                }
            }
        }

        // DEP BOILER: current permits expiring in 12/6/3/1 months, 2 weeks or 1 week.
        $targets = collect([
            $today->addMonths(12), $today->addMonths(6), $today->addMonths(3),
            $today->addMonths(1), $today->addWeeks(2), $today->addWeeks(1),
        ])->map(fn ($d) => $d->format('Y-m-d'))->flip();

        foreach (DepCatsPermits::where('status', 'LIKE', '%CURRENT%')->get() as $boiler) {
            if (isset($targets[$boiler->expirationDate()])) {
                $this->remind($boiler, 'inspections', false);
            }
        }

        // DEP BOILER EXPIRED: on the 15th, unless renewed.
        if ($today->format('d') === '15') {
            $current = DepCatsPermits::where('status', 'LIKE', '%CURRENT%')->get()->groupBy('bbl');
            foreach (DepCatsPermits::where('status', 'LIKE', '%EXPIRED%')->get() as $boiler) {
                $exp = $boiler->expirationDate();
                $renewed = ($current[$boiler->bbl] ?? collect())->contains(function ($c) use ($exp) {
                    return $exp && $c->issueDate() && $c->issueDate() >= $exp;
                });
                if (!$renewed) {
                    $this->remind($boiler, 'inspections', true);
                }
            }
        }

        // FACADE: latest filing per building only.
        $latestFacade = DobNowFacadeFilings::all()
            ->filter(fn ($f) => $f->submittedOn())
            ->groupBy('bin')
            ->map(fn ($g) => $g->sortByDesc(fn ($f) => $f->submittedOn())->first());
        $fiveYearsAgo = $today->subYears(5)->format('Y-m-d');
        $facadeTargets = collect([
            $today->subYears(3), $today->subYears(2), $today->subYears(1),
            $today->subMonths(6), $today->subMonths(3), $today->subMonths(1), $today->subWeeks(2),
        ])->map(fn ($d) => $d->format('Y-m-d'))->flip();

        foreach ($latestFacade as $facade) {
            $submitted = $facade->submittedOn();
            if ($submitted < $fiveYearsAgo) {
                if ($today->format('d') === '15') {
                    $this->remind($facade, 'inspections', true);
                }
            } elseif (isset($facadeTargets[$submitted])) {
                $this->remind($facade, 'inspections', false);
            }
        }

        // OTHERS: reminders the member set up themselves; always sent.
        foreach (OtherInspections::where('alert_date', $today->format('Y-m-d'))->get() as $other) {
            if ($other->property) {
                $this->notifyProperty($other->property, $other, false, null);
            }
        }

        $this->line(($this->option('dry-run') ? '[dry run] ' : '') . "Reminders: {$this->count}");
        Log::info('send:reminders finished', ['count' => $this->count, 'dry_run' => (bool) $this->option('dry-run')]);
        return 0;
    }

    protected function remind($item, ?string $flag, bool $expired): void
    {
        foreach ($item->properties as $property) {
            $this->notifyProperty($property, $item, $expired, $flag);
        }
    }

    protected function notifyProperty($property, $item, bool $expired, ?string $flag): void
    {
        $user = $property->user;
        if (!$user) {
            return;
        }

        $pref = $this->settings->get($user->id);
        $channels = ['mail', 'database'];
        if ($pref) {
            // Agency flags are not member-chosen yet (the checkboxes are hidden
            // in settings), so only the email/app choice is honoured here.
            if ($flag && config('alerts.respect_agency_flags') && !$pref->{$flag}) {
                return; // member turned these reminders off
            }
            if ($pref->sent_by === 'app') {
                $channels = ['database'];
            }
        }

        $key = $user->id . ':' . get_class($item) . ':' . $item->getKey() . ':' . $property->id;
        if (isset($this->sentKeys[$key])) {
            return;
        }
        $this->sentKeys[$key] = true;

        $this->perUser[$user->id] = ($this->perUser[$user->id] ?? 0) + 1;
        if ($this->perUser[$user->id] > self::MAX_PER_USER_PER_RUN) {
            if ($this->perUser[$user->id] === self::MAX_PER_USER_PER_RUN + 1) {
                Log::warning("send:reminders capped user {$user->id} at " . self::MAX_PER_USER_PER_RUN);
            }
            return;
        }

        $this->count++;
        if ($this->option('dry-run')) {
            $this->line(sprintf('%s | %s | %s | %s | %s', $user->email, class_basename($item), $item->getKey(),
                trim($property->house_number . ' ' . $property->stname), implode('+', $channels) . ($expired ? ' | expired' : '')));
            return;
        }

        $n = new ReminderNotification($property, $item, $expired);
        $n->channels = $channels;
        $user->notify($n);
    }

    protected function year($raw, string $format): ?int
    {
        if (!$raw) {
            return null;
        }
        try {
            return (int) Carbon::createFromFormat($format, (string) $raw)->format('Y');
        } catch (\Throwable $e) {
            try {
                return (int) Carbon::parse((string) $raw)->format('Y');
            } catch (\Throwable $e) {
                return null;
            }
        }
    }
}

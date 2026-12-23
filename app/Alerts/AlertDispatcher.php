<?php

namespace App\Alerts;

use App\Notifications\AlertEmailNotification;
use App\User;
use App\UserNotifySettings;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Decides who gets which alert, then sends (or, in dry-run, writes) one email
 * per member. Every guard against over-sending lives here:
 *
 *  - mode off: nothing happens; dryrun: files only, never mail
 *  - ALERTS_ONLY_TO: in live mode, only these addresses get mail
 *  - only events recorded in the last 36 hours are ever considered
 *  - one email per member per run, grouped by building
 *  - each event goes to each member at most once (unique index)
 *  - instant: max one per building per hour, none in quiet hours
 *  - daily cap per member; anything over it waits for the digest
 *  - run circuit breaker: if a run would send more than
 *    ALERTS_MAX_EMAILS_PER_RUN emails, it sends nothing and logs
 */
class AlertDispatcher
{
    const LOOKBACK_HOURS = 36;

    protected string $mode;
    protected ?string $runId = null;
    public array $report = ['members' => 0, 'emails' => 0, 'events' => 0, 'skipped' => [], 'aborted' => false];

    public function __construct()
    {
        $this->mode = config('alerts.mode', 'off');
    }

    public function enabled(): bool
    {
        return in_array($this->mode, ['dryrun', 'live'], true);
    }

    /* ---------------------------------------------------------------- */

    public function runInstant(): array
    {
        if (!$this->enabled() || $this->inQuietHours()) {
            return $this->report;
        }

        $events = DB::table('alert_events')
            ->where('status', 'pending')
            ->where('severity', 'critical')
            ->whereNull('instant_processed_at')
            ->where('created_at', '>=', now()->subHours(self::LOOKBACK_HOURS))
            ->orderBy('id')
            ->get();

        $plan = $this->plan($events, 'instant');
        $this->execute($plan, 'instant');

        if (!$this->report['aborted']) {
            DB::table('alert_events')->whereIn('id', $events->pluck('id'))
                ->update(['instant_processed_at' => now(), 'updated_at' => now()]);
        }
        return $this->report;
    }

    public function runDigest(): array
    {
        if (!$this->enabled()) {
            return $this->report;
        }

        // Anything pending that is too old is never sent.
        DB::table('alert_events')
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subHours(self::LOOKBACK_HOURS))
            ->update(['status' => 'expired', 'updated_at' => now()]);

        $events = DB::table('alert_events')
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subHours(self::LOOKBACK_HOURS))
            ->orderBy('id')
            ->get();

        $plan = $this->plan($events, 'digest');
        $this->execute($plan, 'digest');

        if (!$this->report['aborted']) {
            DB::table('alert_events')->whereIn('id', $events->pluck('id'))
                ->update(['status' => 'done', 'digest_processed_at' => now(), 'updated_at' => now()]);
        }
        return $this->report;
    }

    /* ---------------------------------------------------------------- */

    /**
     * Build [user_id => Collection of events] without sending anything.
     */
    protected function plan(Collection $events, string $channel): array
    {
        if ($events->isEmpty()) {
            return [];
        }

        $bins = $events->pluck('bin')->filter()->unique()->values();
        $bbls = $events->pluck('bbl')->filter()->unique()->values();

        $props = DB::table('properties')
            ->select('user_id', 'bin', 'bbl')
            ->whereNotNull('user_id')
            ->where(function ($q) use ($bins, $bbls) {
                $q->whereIn('bin', $bins)->orWhereIn('bbl', $bbls);
            })->get();

        $already = DB::table('alert_deliveries')
            ->whereIn('alert_event_id', $events->pluck('id'))
            ->get(['alert_event_id', 'user_id'])
            ->map(fn ($d) => $d->alert_event_id . ':' . $d->user_id)
            ->flip();

        $plan = [];
        $users = User::whereIn('id', $props->pluck('user_id')->unique())->get()->keyBy('id');
        $settings = UserNotifySettings::whereIn('user_id', $users->keys())->get()->keyBy('user_id');

        foreach ($users as $user) {
            if (!$user->email || $user->level() <= 2) {
                continue; // same member level the old alerts used
            }
            $pref = $settings->get($user->id);
            $sentBy = $pref->sent_by ?? '';
            if (in_array($sentBy, ['app'], true)) {
                $this->skip('email_off');
                continue;
            }
            // Members who never chose a preference get the daily digest only.
            if ($channel === 'instant' && !in_array($sentBy, ['email', 'both'], true)) {
                continue;
            }

            $mine = $props->where('user_id', $user->id);
            $myBins = $mine->pluck('bin')->filter()->flip();
            $myBbls = $mine->pluck('bbl')->filter()->flip();

            $list = $events->filter(function ($e) use ($myBins, $myBbls, $pref, $already, $user) {
                if (isset($already[$e->id . ':' . $user->id])) {
                    return false;
                }
                if (!(($e->bin && isset($myBins[$e->bin])) || ($e->bbl && isset($myBbls[$e->bbl])))) {
                    return false;
                }
                // Per-agency opt-outs are only honoured when config says the
                // portal lets members set them. The agency checkboxes have been
                // hidden in the settings screen, so the stored flags were never
                // chosen by members and must not silence alerts.
                if (config('alerts.respect_agency_flags') && $pref && $e->flag && isset($pref->{$e->flag}) && !$pref->{$e->flag}) {
                    return false; // member turned this agency off
                }
                return true;
            })->values();

            if ($channel === 'instant') {
                $list = $list->filter(fn ($e) => !$this->buildingAlertedWithinHour($user->id, $e))->values();
                if ($list->isNotEmpty() && $this->emailsToday($user->id) >= config('alerts.max_emails_per_user_per_day', 10) - 1) {
                    $this->skip('daily_cap_instant_to_digest');
                    continue; // keep room for the digest
                }
            } elseif ($this->emailsToday($user->id) >= config('alerts.max_emails_per_user_per_day', 10)) {
                $this->skip('daily_cap');
                continue;
            }

            if ($list->isNotEmpty()) {
                $plan[$user->id] = ['user' => $user, 'events' => $list];
            }
        }

        return $plan;
    }

    protected function execute(array $plan, string $channel): void
    {
        $max = (int) env('ALERTS_MAX_EMAILS_PER_RUN', 300);
        if (count($plan) > $max) {
            $this->report['aborted'] = true;
            Log::critical("Alerts {$channel}: run would send " . count($plan) . " emails (limit {$max}). Nothing sent. Check the sync before raising ALERTS_MAX_EMAILS_PER_RUN.");
            return;
        }

        $this->runId = now()->format('Ymd-His') . '-' . $channel;
        $allow = collect(explode(',', (string) env('ALERTS_ONLY_TO', '')))
            ->map(fn ($e) => strtolower(trim($e)))->filter()->flip();

        foreach ($plan as $userId => $item) {
            $user = $item['user'];
            $events = $item['events'];
            $batch = (string) Str::uuid();
            $status = 'sent';
            $reason = null;

            if ($this->mode === 'dryrun') {
                $status = 'dryrun';
            } elseif ($allow->isNotEmpty() && !isset($allow[strtolower($user->email)])) {
                $status = 'held';
                $reason = 'not_in_ALERTS_ONLY_TO';
            }

            $notification = new AlertEmailNotification($events, $channel, $this->unsubscribeUrl($user));

            try {
                if ($status === 'dryrun') {
                    $html = (string) $notification->toMail($user)->render();
                    Storage::disk('local')->put("alerts-dryrun/{$this->runId}/user-{$user->id}.html",
                        "<!-- to: {$user->email} | subject: " . e($notification->subject($user)) . " -->\n" . $html);
                } elseif ($status === 'sent') {
                    $user->notifyNow($notification);
                }
            } catch (\Throwable $e) {
                $status = 'failed';
                $reason = mb_substr($e->getMessage(), 0, 60);
                Log::error("Alert email failed for user {$user->id}: " . $e->getMessage());
            }

            $rows = $events->map(fn ($e) => [
                'alert_event_id' => $e->id,
                'user_id' => $user->id,
                'batch_id' => $batch,
                'channel' => $channel,
                'status' => $status,
                'reason' => $reason,
                'sent_at' => $status === 'sent' ? now() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all();
            DB::table('alert_deliveries')->insertOrIgnore($rows);

            $this->report['members']++;
            $this->report['events'] += $events->count();
            if ($status === 'sent') {
                $this->report['emails']++;
            }
        }
    }

    /* ---------------------------------------------------------------- */

    protected function buildingAlertedWithinHour(int $userId, $event): bool
    {
        $minutes = (int) config('alerts.instant_per_building_minutes', 60);
        return DB::table('alert_deliveries as d')
            ->join('alert_events as e', 'e.id', '=', 'd.alert_event_id')
            ->where('d.user_id', $userId)
            ->where('d.channel', 'instant')
            ->whereIn('d.status', ['sent', 'dryrun'])
            ->where('d.created_at', '>=', now()->subMinutes($minutes))
            ->where(function ($q) use ($event) {
                if ($event->bin) {
                    $q->orWhere('e.bin', $event->bin);
                }
                if ($event->bbl) {
                    $q->orWhere('e.bbl', $event->bbl);
                }
            })->exists();
    }

    protected function emailsToday(int $userId): int
    {
        $start = now(config('alerts.timezone'))->startOfDay()->setTimezone(config('app.timezone'));
        return (int) DB::table('alert_deliveries')
            ->where('user_id', $userId)
            ->where('status', 'sent')
            ->where('created_at', '>=', $start)
            ->distinct()->count('batch_id');
    }

    protected function inQuietHours(): bool
    {
        $tz = config('alerts.timezone', 'America/New_York');
        $now = now($tz)->format('H:i');
        $start = config('alerts.quiet_hours.start', '21:00');
        $end = config('alerts.quiet_hours.end', '07:00');
        return $start > $end ? ($now >= $start || $now < $end) : ($now >= $start && $now < $end);
    }

    protected function unsubscribeUrl(User $user): string
    {
        return URL::signedRoute('alerts.unsubscribe', ['user' => $user->id]);
    }

    protected function skip(string $why): void
    {
        $this->report['skipped'][$why] = ($this->report['skipped'][$why] ?? 0) + 1;
    }
}

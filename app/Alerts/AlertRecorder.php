<?php

namespace App\Alerts;

use App\Models\ODataModel;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Turns a synced record change into one row in alert_events.
 *
 * Nothing here sends email. It decides whether a change is worth telling a
 * member about and, if not, records why (suppress_reason) so it can be
 * audited. It never throws: a failure here must not break the data sync.
 */
class AlertRecorder
{
    // Window in which a newly added building is treated as a silent baseline.
    const BASELINE_HOURS = 48;

    public static function record(ODataModel $model, string $change, array $changedFields = []): void
    {
        try {
            (new static)->handle($model, $change, $changedFields);
        } catch (\Throwable $e) {
            Log::warning('AlertRecorder skipped a change: ' . $e->getMessage());
        }
    }

    protected function handle(ODataModel $model, string $change, array $changedFields): void
    {
        if (config('alerts.mode', 'off') === 'off') {
            return;
        }

        $class = get_class($model);
        $cfg = config('alerts.datasets')[$class] ?? null;
        if (!$cfg) {
            return; // dataset not alertable
        }

        $bin = $model->bin ?? null;
        $bbl = $model->bbl ?? null;
        $recordDate = $this->recordDate($model, $cfg['date'] ?? null);

        // Values that actually changed (new values), for updates.
        $changes = [];
        foreach ($changedFields as $field => $old) {
            $changes[$field] = ['from' => $old, 'to' => $model->getAttribute($field)];
        }

        $status = 'pending';
        $reason = null;

        if ($change === 'new' && $recordDate && $recordDate->lt(now()->subDays(config('alerts.max_age_days', 14)))) {
            $status = 'suppressed';
            $reason = 'older_than_window';
        }

        if ($status === 'pending' && !$this->buildingIsWatchedAndSettled($model, $bin, $bbl)) {
            $status = 'suppressed';
            $reason = 'baseline_or_unwatched';
        }

        $severity = $this->severity($model, $change, $changes);
        $key = (string) $model->getKey();

        $dedupe = hash('sha256', implode('|', [
            $class, $key, $change,
            json_encode(array_map(fn ($c) => $c['to'], $changes)),
        ]));

        DB::table('alert_events')->insertOrIgnore([
            'dataset' => $class,
            'dataset_label' => $cfg['label'],
            'agency' => $cfg['agency'] ?? null,
            'flag' => $cfg['flag'] ?? null,
            'record_key' => mb_substr($key, 0, 191),
            'change_type' => $change,
            'bin' => $bin,
            'bbl' => $bbl,
            'record_date' => $recordDate ? $recordDate->toDateString() : null,
            'severity' => $severity,
            'summary' => $this->summary($model, $cfg, $change, $changes),
            'changes' => $changes ? json_encode($changes) : null,
            'dedupe_key' => $dedupe,
            'status' => $status,
            'suppress_reason' => $reason,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * A building is alertable only once a member watches it AND its first
     * full sync has finished (sync_at set) AND it was not added in the last
     * 48 hours. This keeps a newly added building's history out of email.
     */
    protected function buildingIsWatchedAndSettled(ODataModel $model, $bin, $bbl): bool
    {
        $column = ($model->dataColumn ?? 'bin') === 'bbl' ? 'bbl' : 'bin';
        $value = $column === 'bbl' ? $bbl : $bin;
        if ($value === null || $value === '') {
            return false;
        }

        return DB::table('properties')
            ->where($column, $value)
            ->whereNotNull('sync_at')
            ->where(function ($q) {
                $q->whereNull('created_at')->orWhere('created_at', '<', now()->subHours(self::BASELINE_HOURS));
            })
            ->exists();
    }

    protected function recordDate(ODataModel $model, ?string $field): ?Carbon
    {
        if (!$field) {
            return null;
        }
        $raw = $model->getAttribute($field);
        if (!$raw) {
            return null;
        }
        try {
            if ($raw instanceof \DateTimeInterface) {
                return Carbon::instance($raw);
            }
            $raw = (string) $raw;
            if (preg_match('/^\d{8}$/', $raw)) {
                return Carbon::createFromFormat('Ymd', $raw)->startOfDay();
            }
            return Carbon::parse($raw);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Critical = worth an email right away. Everything else waits for the
     * morning digest.
     */
    protected function severity(ODataModel $model, string $change, array $changes): string
    {
        $class = class_basename($model);

        if ($change === 'new' && in_array($class, ['FdnyActiveViolOrders', 'HpdRepairVacateOrders'], true)) {
            return 'critical';
        }

        if ($change === 'new' && $class === 'HpdViolations'
            && strtoupper(trim((string) $model->getAttribute('class'))) === 'C') {
            return 'critical';
        }

        if ($change === 'new' && $class === 'DobComplaints') {
            try {
                $code = $model->complaintCode;
                if ($code && stripos((string) $code->description, 'ORDER') !== false) {
                    return 'critical'; // stop-work / vacate type complaint
                }
            } catch (\Throwable $e) {
                // code table missing: treat as normal
            }
        }

        if (in_array($class, ['EcbViolations', 'OathHearings'], true)
            && ($change === 'new' || array_key_exists('hearing_date', $changes))) {
            $hearing = $this->recordDate($model, 'hearing_date');
            if ($hearing && $hearing->isFuture() && $hearing->lte(now()->addDays(7))) {
                return 'critical';
            }
        }

        return 'normal';
    }

    protected function summary(ODataModel $model, array $cfg, string $change, array $changes): string
    {
        $parts = [];
        foreach ($cfg['detail'] ?? [] as $field) {
            $v = trim((string) $model->getAttribute($field));
            if ($v !== '') {
                $parts[] = $v;
            }
        }
        $text = implode(' · ', $parts);

        if ($change === 'updated' && $changes) {
            $bits = [];
            foreach ($changes as $field => $c) {
                $bits[] = str_replace('_', ' ', $field) . ': ' . ($c['from'] ?? '—') . ' → ' . ($c['to'] ?? '—');
            }
            $text = trim($text . ($text ? ' — ' : '') . implode('; ', $bits));
        }

        return mb_substr($text, 0, 500);
    }
}

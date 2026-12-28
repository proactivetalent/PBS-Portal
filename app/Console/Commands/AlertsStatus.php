<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Read-only report: what the alert system has recorded and sent.
 */
class AlertsStatus extends Command
{
    protected $signature = 'alerts:status {--hours=24}';
    protected $description = 'Show alert events and deliveries for the last N hours (read only)';

    public function handle()
    {
        $since = now()->subHours((int) $this->option('hours'));
        $this->info('Mode: ' . config('alerts.mode') . '   Only to: ' . (config('alerts.only_to') ?: '(everyone)'));

        $this->table(['status', 'reason', 'severity', 'count'], DB::table('alert_events')
            ->select('status', 'suppress_reason', 'severity', DB::raw('count(*) as n'))
            ->where('created_at', '>=', $since)
            ->groupBy('status', 'suppress_reason', 'severity')->get()
            ->map(fn ($r) => [$r->status, $r->suppress_reason, $r->severity, $r->n])->all());

        $this->table(['channel', 'status', 'emails', 'members'], DB::table('alert_deliveries')
            ->select('channel', 'status', DB::raw('count(distinct batch_id) as emails'), DB::raw('count(distinct user_id) as members'))
            ->where('created_at', '>=', $since)
            ->groupBy('channel', 'status')->get()
            ->map(fn ($r) => [$r->channel, $r->status, $r->emails, $r->members])->all());

        $this->line('Legacy alert_collector rows (never sent by the new system): ' . DB::table('alert_collector')->count());
        return 0;
    }
}

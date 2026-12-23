<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\DB;

/**
 * Queued at the END of a sync run, on the same oDataSync queue, so it runs
 * after the record jobs from that run. Marks buildings whose first full sync
 * is done. Before this, sync_at was only set by the old alert email command,
 * so buildings added while alerts were paused kept re-downloading their full
 * history on every sync.
 */
class MarkPropertiesSynced implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public $startedAt;

    public function __construct($startedAt)
    {
        $this->startedAt = $startedAt;
    }

    public function handle()
    {
        DB::table('properties')
            ->whereNull('sync_at')
            ->where(function ($q) {
                $q->whereNull('created_at')->orWhere('created_at', '<', $this->startedAt);
            })
            ->update(['sync_at' => $this->startedAt]);
    }
}

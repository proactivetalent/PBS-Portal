<?php

namespace App\Console\Commands;

use App\Alerts\AlertDispatcher;
use Illuminate\Console\Command;

class AlertsDigest extends Command
{
    protected $signature = 'alerts:digest';
    protected $description = 'Send the daily building digest (respects ALERTS_MODE and caps)';

    public function handle()
    {
        $r = (new AlertDispatcher)->runDigest();
        $this->line('mode=' . config('alerts.mode') . ' ' . json_encode($r));
        return 0;
    }
}

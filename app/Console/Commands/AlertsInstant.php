<?php

namespace App\Console\Commands;

use App\Alerts\AlertDispatcher;
use Illuminate\Console\Command;

class AlertsInstant extends Command
{
    protected $signature = 'alerts:instant';
    protected $description = 'Send critical building alerts (respects ALERTS_MODE, quiet hours and caps)';

    public function handle()
    {
        $r = (new AlertDispatcher)->runInstant();
        $this->line('mode=' . config('alerts.mode') . ' ' . json_encode($r));
        return 0;
    }
}

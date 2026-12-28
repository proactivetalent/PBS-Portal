<?php

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Kordy\Ticketit\Controllers\InstallController;
use Kordy\Ticketit\TicketitServiceProvider as PackageProvider;

/**
 * The support-ticket package checks on every request whether its database
 * tables are installed (two or three queries to a distant database), and does
 * nothing more when they are not listed. This keeps the same outcome but
 * remembers the answer for an hour. To re-check at once: php artisan cache:forget ticketit:installed
 */
class TicketitServiceProvider extends PackageProvider
{
    private const INSTALL_PATHS = ['tickets-install', 'tickets-upgrade', 'tickets', 'tickets-admin'];

    public function boot()
    {
        $needsCheck = in_array(request()->path(), self::INSTALL_PATHS, true)
            || !empty($_SERVER['ARTISAN_TICKETIT_INSTALLING']);

        if ($needsCheck || $this->installed()) {
            parent::boot();
        }
    }

    private function installed(): bool
    {
        // Stored as yes/no text: a cached false would look like a cache miss to some stores.
        return Cache::remember('ticketit:installed', now()->addHour(), function () {
            if (!Schema::hasTable('migrations')) {
                return 'no';
            }
            $installer = new InstallController();

            return empty($installer->inactiveMigrations()) && !$installer->inactiveSettings() ? 'yes' : 'no';
        }) === 'yes';
    }
}

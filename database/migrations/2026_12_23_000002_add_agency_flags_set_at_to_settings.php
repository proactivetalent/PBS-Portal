<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Records when a member actually chose their per-agency alert/reminder flags.
 * Rows without it keep every agency on (the flags there were never chosen).
 * Adds one nullable column to two existing tables; no data is changed.
 * Same SQL: database/sql/agency_flags_set_at.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['user_notify_settings', 'user_reminder_settings'] as $table) {
            if (Schema::hasTable($table) && !Schema::hasColumn($table, 'agency_flags_set_at')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->timestamp('agency_flags_set_at')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['user_notify_settings', 'user_reminder_settings'] as $table) {
            if (Schema::hasColumn($table, 'agency_flags_set_at')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropColumn('agency_flags_set_at');
                });
            }
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alert ledger. Adds two NEW tables only; no existing table is changed or
 * read from. The same SQL is in database/sql/alert_ledger.sql for servers
 * that do not run migrations.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('alert_events')) {
            Schema::create('alert_events', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('dataset', 191);          // model class
                $table->string('dataset_label', 120);
                $table->string('agency', 40)->nullable();
                $table->string('flag', 20)->nullable();  // member setting that controls it
                $table->string('record_key', 191);
                $table->string('change_type', 10);       // new | updated
                $table->string('bin', 20)->nullable();
                $table->string('bbl', 20)->nullable();
                $table->date('record_date')->nullable();
                $table->string('severity', 10)->default('normal'); // critical | normal
                $table->text('summary')->nullable();
                $table->json('changes')->nullable();
                $table->string('dedupe_key', 64)->unique();
                $table->string('status', 12)->default('pending'); // pending | suppressed | done | expired
                $table->string('suppress_reason', 40)->nullable();
                $table->timestamp('instant_processed_at')->nullable();
                $table->timestamp('digest_processed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->index('bin');
                $table->index('bbl');
            });
        }

        if (!Schema::hasTable('alert_deliveries')) {
            Schema::create('alert_deliveries', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('alert_event_id');
                $table->unsignedBigInteger('user_id');
                $table->uuid('batch_id');                 // one email = one batch
                $table->string('channel', 10);            // instant | digest
                $table->string('status', 10);             // sent | dryrun | held | failed
                $table->string('reason', 60)->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->unique(['alert_event_id', 'user_id']);
                $table->index(['user_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_deliveries');
        Schema::dropIfExists('alert_events');
    }
};

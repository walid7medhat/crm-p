<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('owner_pulse_events')) {
            return;
        }

        DB::statement('ALTER TABLE owner_pulse_events MODIFY lead_history_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE owner_pulse_events MODIFY lead_history_id BIGINT UNSIGNED NOT NULL');
    }
};

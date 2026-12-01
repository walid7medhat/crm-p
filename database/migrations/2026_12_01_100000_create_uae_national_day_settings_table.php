<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Platform-wide UAE National Day celebration. One row, not brand-owned.
 * Inserted inactive: manual start/stop override the schedule, and the
 * schedule itself is off until a super admin turns it on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uae_national_day_settings', function (Blueprint $table) {
            $table->id();
            $table->string('manual_override', 16)->nullable();
            $table->boolean('schedule_enabled')->default(false);
            $table->string('season_start', 5)->default('12-02');
            $table->string('season_end', 5)->default('12-02');
            $table->string('timezone', 64)->default('Asia/Dubai');
            $table->boolean('show_flags')->default(true);
            $table->boolean('show_badge')->default(true);
            $table->boolean('show_decorations')->default(true);
            $table->string('intensity', 16)->default('normal');
            $table->string('welcome_message', 180)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('uae_national_day_settings')->insert([
            'manual_override' => null,
            'schedule_enabled' => false,
            'season_start' => '12-02',
            'season_end' => '12-02',
            'timezone' => 'Asia/Dubai',
            'show_flags' => true,
            'show_badge' => true,
            'show_decorations' => true,
            'intensity' => 'normal',
            'welcome_message' => 'Happy UAE National Day',
            'updated_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('uae_national_day_settings');
    }
};

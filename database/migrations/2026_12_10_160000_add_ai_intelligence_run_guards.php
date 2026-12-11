<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Open-run dedupe and actual OpenAI usage counters.
 * Does not change CRM lead tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_analysis_runs')) {
            return;
        }

        Schema::table('ai_analysis_runs', function (Blueprint $table) {
            if (! Schema::hasColumn('ai_analysis_runs', 'open_dedupe_key')) {
                $table->string('open_dedupe_key', 80)->nullable()->unique();
            }
            if (! Schema::hasColumn('ai_analysis_runs', 'input_tokens')) {
                $table->unsignedBigInteger('input_tokens')->nullable();
            }
            if (! Schema::hasColumn('ai_analysis_runs', 'output_tokens')) {
                $table->unsignedBigInteger('output_tokens')->nullable();
            }
            if (! Schema::hasColumn('ai_analysis_runs', 'request_count')) {
                $table->unsignedInteger('request_count')->default(0);
            }
            if (! Schema::hasColumn('ai_analysis_runs', 'usage_complete')) {
                $table->boolean('usage_complete')->default(true);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_analysis_runs') || ! Schema::hasColumn('ai_analysis_runs', 'open_dedupe_key')) {
            return;
        }

        Schema::table('ai_analysis_runs', function (Blueprint $table) {
            $table->dropUnique(['open_dedupe_key']);
            $table->dropColumn(['open_dedupe_key', 'input_tokens', 'output_tokens', 'request_count', 'usage_complete']);
        });
    }
};

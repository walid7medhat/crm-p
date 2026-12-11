<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Isolated AI Intelligence storage. Does not alter leads or other CRM tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_analysis_runs')) {
            Schema::create('ai_analysis_runs', function (Blueprint $table) {
                $table->id();
                $table->string('brand_key', 32)->default('oia')->index();
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->string('analysis_type', 40);
                $table->unsignedBigInteger('stage_id')->nullable()->index();
                $table->string('stage_label', 120)->nullable();
                $table->string('branch_key', 32)->default('all');
                $table->date('date_from');
                $table->date('date_to');
                $table->json('sections');
                $table->text('instruction');
                $table->string('model', 64);
                $table->string('prompt_version', 16);
                $table->char('config_hash', 64)->index();
                $table->string('status', 16)->default('queued')->index();
                $table->unsignedInteger('total_eligible')->default(0);
                $table->unsignedInteger('total_scanned')->default(0);
                $table->unsignedInteger('processed_count')->default(0);
                $table->unsignedInteger('total_matched')->default(0);
                $table->unsignedInteger('total_unmatched')->default(0);
                $table->unsignedInteger('total_review')->default(0);
                $table->unsignedTinyInteger('progress_percent')->default(0);
                $table->unsignedBigInteger('cursor_lead_id')->default(0);
                $table->json('summary')->nullable();
                $table->string('error_message', 500)->nullable();
                $table->boolean('truncated')->default(false);
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->index(['brand_key', 'status']);
                $table->index(['created_by', 'created_at']);
            });
        }

        if (! Schema::hasTable('ai_lead_insights')) {
            Schema::create('ai_lead_insights', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ai_analysis_run_id')->constrained('ai_analysis_runs')->cascadeOnDelete();
                $table->unsignedBigInteger('lead_id')->index();
                $table->string('lead_name', 255)->nullable();
                $table->string('lead_number', 64)->nullable();
                $table->string('stage_name', 120)->nullable();
                $table->string('branch_label', 80)->nullable();
                $table->string('classification', 16)->index();
                $table->unsignedTinyInteger('confidence')->default(0);
                $table->text('reason')->nullable();
                $table->json('evidence')->nullable();
                $table->json('keywords')->nullable();
                $table->json('match_reasons')->nullable();
                $table->char('fingerprint', 64)->index();
                $table->boolean('reused')->default(false);
                $table->timestamps();

                $table->unique(['ai_analysis_run_id', 'lead_id'], 'ai_insights_run_lead_unique');
                $table->index(['ai_analysis_run_id', 'classification']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_lead_insights');
        Schema::dropIfExists('ai_analysis_runs');
    }
};

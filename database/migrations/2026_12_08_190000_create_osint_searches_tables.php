<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Super-admin OSINT username searches (public profile URLs only).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('osint_searches')) {
            Schema::create('osint_searches', function (Blueprint $table) {
                $table->id();
                $table->string('brand_key', 32)->default('oia')->index();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('username', 32);
                $table->string('status', 16)->default('queued')->index();
                $table->unsignedInteger('platforms_checked')->default(0);
                $table->unsignedInteger('matches_found')->default(0);
                $table->unsignedInteger('not_found')->default(0);
                $table->unsignedInteger('unchecked')->default(0);
                $table->string('error_message', 255)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (! Schema::hasTable('osint_search_results')) {
            Schema::create('osint_search_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('osint_search_id')->constrained('osint_searches')->cascadeOnDelete();
                $table->string('platform', 80);
                $table->string('status', 16);
                $table->string('profile_url', 500)->nullable();
                $table->timestamps();

                $table->index(['osint_search_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('osint_search_results');
        Schema::dropIfExists('osint_searches');
    }
};

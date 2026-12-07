<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agent QR business card:
 *  - users.card_token: random, unguessable code behind each agent's public /card/{token} page.
 *  - qr_card_settings: one row per company (brand_key) — link style, which agent
 *    details the public page shows, and the company's social links.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'card_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('card_token', 32)->nullable()->unique()->after('avatar');
            });
        }

        if (! Schema::hasTable('qr_card_settings')) {
            Schema::create('qr_card_settings', function (Blueprint $table) {
                $table->id();
                $table->string('brand_key', 32)->default('oia')->unique();
                $table->string('link_style', 16)->default('icons'); // icons | cards
                $table->boolean('show_mobile')->default(true);
                $table->boolean('show_whatsapp')->default(true);
                $table->boolean('show_email')->default(true);
                $table->boolean('show_branch')->default(true);
                $table->boolean('show_save_contact')->default(true);
                $table->json('links')->nullable();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_card_settings');

        if (Schema::hasColumn('users', 'card_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['card_token']);
                $table->dropColumn('card_token');
            });
        }
    }
};

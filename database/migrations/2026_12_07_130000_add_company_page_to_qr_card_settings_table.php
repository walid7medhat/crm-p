<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QR card: company links page (/links) + agent page switches.
 *  - show_social_links: social links on the agent's scan page.
 *  - show_company_link: "OIA Properties ↗" bar/button on the agent page → /links.
 *  - company_email: optional email shown on the company links page.
 *  - is_enabled: master switch, OFF by default — agents see nothing and the public
 *    pages answer "not available" until an admin activates the QR card.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qr_card_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('qr_card_settings', 'is_enabled')) {
                $table->boolean('is_enabled')->default(false)->after('brand_key');
            }
            if (! Schema::hasColumn('qr_card_settings', 'show_social_links')) {
                $table->boolean('show_social_links')->default(true)->after('show_save_contact');
            }
            if (! Schema::hasColumn('qr_card_settings', 'show_company_link')) {
                $table->boolean('show_company_link')->default(true)->after('show_social_links');
            }
            if (! Schema::hasColumn('qr_card_settings', 'company_email')) {
                $table->string('company_email', 190)->nullable()->after('show_company_link');
            }
        });
    }

    public function down(): void
    {
        Schema::table('qr_card_settings', function (Blueprint $table) {
            foreach (['is_enabled', 'show_social_links', 'show_company_link', 'company_email'] as $col) {
                if (Schema::hasColumn('qr_card_settings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

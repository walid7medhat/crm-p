<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Deal and listing cards shown under an Ask ALT reply. */
    public function up(): void
    {
        Schema::table('ai_ask_messages', function (Blueprint $table) {
            $table->json('records')->nullable()->after('people');
        });
    }

    public function down(): void
    {
        Schema::table('ai_ask_messages', function (Blueprint $table) {
            $table->dropColumn('records');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Email searches store the address in username and mark query_type = email.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('osint_searches')) {
            return;
        }

        if (! Schema::hasColumn('osint_searches', 'query_type')) {
            Schema::table('osint_searches', function (Blueprint $table) {
                $table->string('query_type', 16)->default('username')->after('username');
            });
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE osint_searches MODIFY username VARCHAR(254) NOT NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('osint_searches', 'query_type')) {
            Schema::table('osint_searches', function (Blueprint $table) {
                $table->dropColumn('query_type');
            });
        }
    }
};

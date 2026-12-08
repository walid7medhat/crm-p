<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Pool "Broker" flag.
 *
 * leads.is_broker is computed when a lead is saved (App\Services\Leads\BrokerDetector) so the
 * pool filters on an indexed column instead of scanning text. broker_override is the admin's
 * manual choice (null = automatic). broker_keywords is the list super_admin manages.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('leads', 'is_broker')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->boolean('is_broker')->default(false)->after('status_lead');
                $table->boolean('broker_override')->nullable()->after('is_broker');
                $table->string('broker_match', 190)->nullable()->after('broker_override');
                $table->index(['stage_id', 'is_broker'], 'leads_stage_is_broker_index');
            });
        }

        if (! Schema::hasTable('broker_keywords')) {
            Schema::create('broker_keywords', function (Blueprint $table) {
                $table->id();
                $table->string('type', 10); // word | domain
                $table->string('value', 150);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->unique(['type', 'value']);
            });

            $now = now();
            $rows = [];
            foreach (['broker', 'brokers', 'agent', 'agents', 'real estate', 'realestate', 'betterhomes', 'better homes', 'psi', 'almira', 'nationwide', 'fam properties', 'وسيط', 'سمسار'] as $word) {
                $rows[] = ['type' => 'word', 'value' => $word, 'created_at' => $now, 'updated_at' => $now];
            }
            foreach (['psi.com', 'psi.net', 'psi.ae', 'almira.com', 'nationwide.com', 'nationwide.ae', 'famproperties.com', 'bhomes.com'] as $domain) {
                $rows[] = ['type' => 'domain', 'value' => $domain, 'created_at' => $now, 'updated_at' => $now];
            }
            DB::table('broker_keywords')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('broker_keywords');

        if (Schema::hasColumn('leads', 'is_broker')) {
            Schema::table('leads', function (Blueprint $table) {
                $table->dropIndex('leads_stage_is_broker_index');
                $table->dropColumn(['is_broker', 'broker_override', 'broker_match']);
            });
        }
    }
};

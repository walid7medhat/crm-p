<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accountant ledger: company debit / credit book. An entry may name a deal and/or an agent:
 *   credit + commission_received + deal  → the deal's "amount received"
 *   debit  + broker_payout + deal/agent  → the deal's "paid to broker" / agent payouts
 * Company-owned data (BrandOwned): brand_key is stamped by the model.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_entries', function (Blueprint $table) {
            $table->id();
            $table->string('brand_key', 32)->nullable()->index();
            $table->date('entry_date');
            $table->enum('type', ['debit', 'credit']);
            $table->string('category', 40);
            $table->decimal('amount', 15, 2);
            $table->foreignId('deal_id')->nullable()->constrained('deals')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference', 120)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['deal_id', 'type']);
            $table->index(['user_id', 'entry_date']);
            $table->index('entry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_entries');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('owner_pulse_events')) {
            Schema::create('owner_pulse_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('lead_history_id')->unique();
                $table->unsignedBigInteger('lead_id');
                $table->string('category', 20);
                $table->timestamp('occurred_at');
                $table->string('contact_outcome', 80)->nullable();
                $table->unsignedBigInteger('deal_id')->nullable();
                $table->timestamps();

                $table->index(['occurred_at', 'id']);
                $table->index(['category', 'occurred_at']);
                $table->index(['lead_id', 'category', 'occurred_at']);
            });
        }

        if (! Schema::hasTable('owner_pulse_acknowledgements')) {
            Schema::create('owner_pulse_acknowledgements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->timestamp('acknowledged_at')->nullable();
                $table->unsignedBigInteger('through_event_id')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('owner_pulse_events');
        Schema::dropIfExists('owner_pulse_acknowledgements');
    }
};

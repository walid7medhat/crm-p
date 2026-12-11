<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_ask_messages', function (Blueprint $table) {
            $table->id();
            $table->string('brand_key', 32)->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('role', 16);
            $table->text('body');
            $table->json('leads')->nullable();
            $table->timestamps();

            $table->index(['brand_key', 'user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_ask_messages');
    }
};

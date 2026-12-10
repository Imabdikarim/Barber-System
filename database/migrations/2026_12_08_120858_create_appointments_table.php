<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained()->restrictOnDelete();
            $table->foreignId('barber_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name');
            $table->string('service_name');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->enum('status', [
                'confirmed',
                'checked_in',
                'in_progress',
                'completed',
                'canceled',
                'no_show',
            ])->default('confirmed');
            $table->timestamps();

            $table->index(['shop_id', 'starts_at']);
            $table->index(['shop_id', 'barber_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
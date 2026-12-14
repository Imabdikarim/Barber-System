<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table): void {
            $table->boolean('booking_listed')->default(false);
            $table->text('payment_instructions')->nullable();
        });

        Schema::table('appointments', function (Blueprint $table): void {
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('service_id')->nullable();
            $table->unsignedInteger('price_cents')->nullable();
            $table->string('payment_status', 20)->nullable();
            $table->dateTime('hold_until')->nullable();
            $table->string('payment_reference')->nullable();
            $table->string('payment_proof')->nullable();
            $table->text('payment_note')->nullable();
            $table->text('payment_instructions_snapshot')->nullable();
            $table->dateTime('requested_start')->nullable();
            $table->index(['shop_id', 'payment_status']);
        });

        DB::table('shops')->whereNotNull('staff_settings')->chunkById(100, function ($shops): void {
            foreach ($shops as $shop) {
                $settings = json_decode($shop->staff_settings, true, flags: JSON_THROW_ON_ERROR);
                $shifts = $settings['shifts'] ?? null;
                if (! $shifts || array_key_exists('custom_barber_ids', $shifts)) {
                    continue;
                }

                $shifts['custom_barber_ids'] = array_values(array_unique(array_map('intval', array_column($shifts['items'], 'barber_id'))));
                $shifts['version']++;
                $settings['shifts'] = $shifts;
                DB::table('shops')->where('id', $shop->id)->update([
                    'staff_settings' => json_encode($settings, JSON_THROW_ON_ERROR),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table): void {
            $table->dropIndex(['shop_id', 'payment_status']);
            $table->dropConstrainedForeignId('customer_id');
            $table->dropColumn([
                'service_id', 'price_cents', 'payment_status', 'hold_until',
                'payment_reference', 'payment_proof', 'payment_note', 'payment_instructions_snapshot', 'requested_start',
            ]);
        });

        Schema::table('shops', function (Blueprint $table): void {
            $table->dropColumn(['booking_listed', 'payment_instructions']);
        });
    }
};

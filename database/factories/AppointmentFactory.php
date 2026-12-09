<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Appointment> */
class AppointmentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $startsAt = now()->addDay();

        return [
            'shop_id' => Shop::factory(),
            'customer_name' => fake()->name(),
            'service_name' => 'Haircut',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes(30),
        ];
    }
}
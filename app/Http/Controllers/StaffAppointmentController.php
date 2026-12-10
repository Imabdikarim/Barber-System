<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Shop;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class StaffAppointmentController extends Controller
{
    public function store(Request $request, Shop $shop): JsonResponse
    {
        $dateFormat = 'date_format:Y-m-d\TH:i:sP,Y-m-d\TH:i:s\Z';

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'service_name' => ['required', 'string', 'max:255'],
            'barber_id' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['bail', 'required', $dateFormat],
            'ends_at' => ['bail', 'required', $dateFormat, 'after:starts_at'],
        ]);

        $startsAt = CarbonImmutable::parse($data['starts_at'])->utc();
        $endsAt = CarbonImmutable::parse($data['ends_at'])->utc();
        $barberId = $data['barber_id'] ?? null;

        $appointment = DB::transaction(function () use ($shop, $barberId, $data, $startsAt, $endsAt): Appointment {
            $lockedShop = Shop::query()->lockForUpdate()->findOrFail($shop->id);

            // Serialize bookings for this barber across shops before checking the calendar.
            $barber = $barberId === null ? null : User::query()->lockForUpdate()->find($barberId);

            Gate::authorize('manage-shop', $lockedShop);

            if ($barberId !== null) {
                if (! $barber || ! $lockedShop->members()->whereKey($barberId)->wherePivot('role', 'barber')->exists()) {
                    throw ValidationException::withMessages([
                        'barber_id' => 'Choose a barber who belongs to this shop.',
                    ]);
                }

                $overlaps = Appointment::query()
                    ->where('barber_id', $barberId)
                    ->whereNotIn('status', ['canceled', 'no_show'])
                    ->where('starts_at', '<', $endsAt)
                    ->where('ends_at', '>', $startsAt)
                    ->exists();

                abort_if($overlaps, 409, 'This barber already has an appointment at that time.');
            }

            return Appointment::create([
                'shop_id' => $lockedShop->id,
                'barber_id' => $barber?->id,
                'customer_name' => $data['customer_name'],
                'service_name' => $data['service_name'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'confirmed',
            ]);
        }, 3);

        return response()->json(['data' => $appointment], 201);
    }
}
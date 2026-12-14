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
    public function __construct(private BookingAvailabilityController $availability) {}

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

            // Lock the barber so bookings at separate shops cannot overlap.
            $barber = $barberId === null ? null : User::query()->lockForUpdate()->find($barberId);

            Gate::authorize('manage-shop', $lockedShop);

            if (! $lockedShop->isOpenForBooking($startsAt, $endsAt)) {
                throw ValidationException::withMessages([
                    'starts_at' => 'Choose a time within the shop’s opening hours.',
                ]);
            }

            if ($barberId !== null) {
                if (! $barber || ! $lockedShop->members()->whereKey($barberId)->wherePivot('role', 'barber')->exists()) {
                    throw ValidationException::withMessages([
                        'barber_id' => 'Choose a barber who belongs to this shop.',
                    ]);
                }

                $overlaps = Appointment::query()
                    ->where('barber_id', $barberId)
                    ->blocking()
                    ->where('starts_at', '<', $endsAt)
                    ->where('ends_at', '>', $startsAt)
                    ->exists();

                abort_if($overlaps, 409, 'This barber already has an appointment at that time.');
            }

            $this->availability->ensureChairCapacity($lockedShop, $startsAt, $endsAt);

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

    public function updateStatus(Request $request, Shop $shop, int $appointment): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:checked_in,in_progress,completed,no_show'],
        ]);

        $user = $request->user();
        $status = $data['status'];

        $booking = DB::transaction(function () use ($shop, $appointment, $user, $status): Appointment {
            $lockedShop = Shop::query()->lockForUpdate()->findOrFail($shop->id);

            $isBarber = $user->activeShops()
                ->whereKey($lockedShop->id)
                ->wherePivot('role', 'barber')
                ->exists();

            abort_unless($isBarber, 403, 'Only a barber at this shop can update an appointment status.');

            $booking = Appointment::query()
                ->where('shop_id', $lockedShop->id)
                ->where('barber_id', $user->id)
                ->where(fn ($query) => $query->whereNull('payment_status')->orWhere('payment_status', 'approved'))
                ->lockForUpdate()
                ->findOrFail($appointment);

            if ($booking->status === $status) {
                return $booking;
            }

            $allowedStatuses = match ($booking->status) {
                'confirmed' => ['checked_in', 'in_progress', 'no_show'],
                'checked_in' => ['in_progress'],
                'in_progress' => ['completed'],
                default => [],
            };

            abort_unless(
                in_array($status, $allowedStatuses, true),
                409,
                'This status change is not allowed for the current appointment status.',
            );

            $booking->status = $status;
            $booking->save();

            return $booking;
        }, 3);

        return response()->json(['data' => $booking]);
    }
}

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
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CustomerBookingController extends Controller
{
    public function __construct(private BookingAvailabilityController $availability) {}

    public function index(Request $request): JsonResponse
    {
        $rows = Appointment::query()->where('customer_id', $request->user()->id)
            ->with(['shop:id,name,slug,payment_instructions,opening_hours,staff_settings', 'barber:id,name'])
            ->latest('starts_at')->latest('id')->simplePaginate(25);

        return response()->json($rows->through(fn (Appointment $booking): array => $this->present($booking)));
    }

    public function store(Request $request, Shop $shop): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'uuid'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'barber_id' => ['nullable', 'integer', 'min:1'],
            'chair_id' => ['nullable', 'uuid'],
        ]);
        $customer = $request->user();

        $booking = DB::transaction(function () use ($shop, $customer, $data): Appointment {
            $locked = Shop::query()->lockForUpdate()->findOrFail($shop->id);
            abort_unless($locked->is_active && filled($locked->payment_instructions), 409, 'This shop has not set up online booking payments.');
            $this->lockPeople($locked, $customer->id);

            abort_if(Appointment::query()->where('customer_id', $customer->id)
                ->where('status', 'confirmed')->whereIn('payment_status', ['awaiting', 'rejected'])
                ->where('hold_until', '>', now()->utc()->toDateTimeString())->exists(),
                409,
                'You already have an active unpaid booking. Open My appointments to finish or cancel it.',
            );

            [$slot, $service] = $this->findSlot($locked, $data);
            $start = CarbonImmutable::parse($slot['starts_at'])->utc();
            $booking = new Appointment;
            $booking->forceFill([
                'shop_id' => $locked->id,
                'customer_id' => $customer->id,
                'barber_id' => $slot['barber_ids'][0],
                'chair_id' => $slot['chair_ids'][0],
                'customer_name' => $customer->name,
                'service_id' => $service['id'],
                'service_name' => $service['name'],
                'price_cents' => (int) round($service['price'] * 100),
                'starts_at' => $start->toDateTimeString(),
                'ends_at' => CarbonImmutable::parse($slot['ends_at'])->utc()->toDateTimeString(),
                'status' => 'confirmed',
                'payment_status' => 'awaiting',
                'payment_instructions_snapshot' => $locked->payment_instructions,
                'hold_until' => $this->deadline($start),
            ])->saveOrFail();

            return $booking;
        }, 3);

        return response()->json(['data' => $this->present($booking)], 201);
    }

    public function proof(Request $request, int $appointment): JsonResponse
    {
        $customerId = $request->user()->id;
        $record = Appointment::query()->where('customer_id', $customerId)->findOrFail($appointment);
        $this->ensurePayable($record);
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:120'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $path = $data['proof']->store('booking-proofs', 'local');
        abort_unless($path, 500, 'The receipt could not be stored.');

        try {
            [$booking, $previous] = DB::transaction(function () use ($record, $customerId, $data, $path): array {
                $shop = Shop::query()->lockForUpdate()->findOrFail($record->shop_id);
                abort_unless($shop->is_active, 409, 'This shop is currently unavailable.');
                $booking = Appointment::query()->where('customer_id', $customerId)->lockForUpdate()->findOrFail($record->id);
                $this->ensurePayable($booking);
                $previous = $booking->payment_proof;

                $booking->forceFill([
                    'payment_status' => 'submitted',
                    'payment_reference' => $data['reference'],
                    'payment_proof' => $path,
                    'payment_note' => null,
                ])->saveOrFail();

                return [$booking, $previous];
            }, 3);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return response()->json(['data' => $this->present($booking)]);
    }

    public function cancel(Request $request, int $appointment): JsonResponse
    {
        $booking = $this->changeOwn($request, $appointment, function (Appointment $booking): void {
            abort_unless($booking->status === 'confirmed' && in_array($booking->payment_status, ['awaiting', 'rejected'], true),
                409, 'Contact the shop about cancelling a booking after submitting payment.');
            $booking->forceFill(['status' => 'canceled', 'hold_until' => null])->saveOrFail();
        });

        return response()->json(['data' => $this->present($booking)]);
    }

    public function reschedule(Request $request, int $appointment): JsonResponse
    {
        $data = $request->validate(['starts_at' => ['required', 'date_format:Y-m-d\TH:i:sP']]);
        $booking = $this->changeOwn($request, $appointment, function (Appointment $booking, Shop $shop) use ($data): void {
            abort_unless($booking->status === 'confirmed' && $booking->payment_status === 'approved'
                && $this->utc($booking, 'starts_at')->isFuture(), 409, 'Only an upcoming confirmed appointment can be rescheduled.');

            [$slot] = $this->findSlot($shop, [
                'starts_at' => $data['starts_at'],
                'service_id' => $booking->service_id,
                'barber_id' => $booking->barber_id,
                'chair_id' => $booking->chair_id,
            ], $booking->id);

            $booking->forceFill(['requested_start' => CarbonImmutable::parse($slot['starts_at'])->utc()->toDateTimeString()])->saveOrFail();
        });

        return response()->json(['data' => $this->present($booking)]);
    }

    public function reviewList(Shop $shop): JsonResponse
    {
        $records = Appointment::query()->where('shop_id', $shop->id)->whereNotNull('customer_id')
            ->where(fn ($query) => $query->whereIn('payment_status', ['submitted', 'approved', 'rejected'])
                ->orWhereNotNull('requested_start'))
            ->with(['shop:id,name,slug,payment_instructions,opening_hours,staff_settings', 'barber:id,name'])
            ->orderByRaw("CASE WHEN payment_status = 'submitted' OR requested_start IS NOT NULL THEN 0 ELSE 1 END")
            ->latest('id')->simplePaginate(25);

        return response()->json($records->through(fn (Appointment $booking): array => $this->present($booking, true)));
    }

    public function receipt(Shop $shop, int $appointment): StreamedResponse
    {
        $booking = Appointment::query()->where('shop_id', $shop->id)->findOrFail($appointment);
        $disk = Storage::disk('local');
        abort_unless($booking->payment_proof && $disk->exists($booking->payment_proof), 404);

        return $disk->download($booking->payment_proof, 'receipt.'.$this->extension($booking->payment_proof), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function review(Request $request, Shop $shop, int $appointment): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,approve_reschedule,reject_reschedule'],
            'note' => ['required_if:action,reject', 'nullable', 'string', 'max:400'],
        ]);

        $booking = DB::transaction(function () use ($shop, $appointment, $data): Appointment {
            $locked = Shop::query()->lockForUpdate()->findOrFail($shop->id);
            Gate::authorize('manage-shop', $locked);
            $booking = Appointment::query()->where('shop_id', $locked->id)->whereNotNull('customer_id')
                ->lockForUpdate()->findOrFail($appointment);

            if (in_array($data['action'], ['approve', 'reject'], true)) {
                $this->reviewPayment($booking, $data);
            } else {
                $this->reviewReschedule($locked, $booking, $data['action']);
            }

            return $booking;
        }, 3);

        return response()->json(['data' => $this->present($booking, true)]);
    }

    private function reviewPayment(Appointment $booking, array $data): void
    {
        abort_unless($booking->payment_status === 'submitted' && $booking->status === 'confirmed',
            409, 'This receipt has already been reviewed.');

        $approved = $data['action'] === 'approve';
        $booking->forceFill([
            'payment_status' => $approved ? 'approved' : 'rejected',
            'payment_note' => $approved ? null : $data['note'],
            'hold_until' => $approved ? null : $this->deadline($this->utc($booking, 'starts_at')),
        ])->saveOrFail();
    }

    private function reviewReschedule(Shop $shop, Appointment $booking, string $action): void
    {
        abort_unless($booking->requested_start && $booking->status === 'confirmed'
            && $booking->payment_status === 'approved', 409, 'There is no pending reschedule request.');

        if ($action === 'approve_reschedule') {
            $this->lockPeople($shop);
            [$slot] = $this->findSlot($shop, [
                'starts_at' => $this->utc($booking, 'requested_start')->toIso8601String(),
                'service_id' => $booking->service_id,
                'barber_id' => $booking->barber_id,
                'chair_id' => $booking->chair_id,
            ], $booking->id);
            $start = CarbonImmutable::parse($slot['starts_at'])->utc();
            $duration = (int) $this->utc($booking, 'starts_at')->diffInMinutes($this->utc($booking, 'ends_at'));
            $slotDuration = (int) $start->diffInMinutes(CarbonImmutable::parse($slot['ends_at']));
            abort_if($duration !== $slotDuration, 409, 'The service duration changed. Contact the customer to arrange a new time.');

            $booking->starts_at = $start->toDateTimeString();
            $booking->ends_at = $start->addMinutes($duration)->toDateTimeString();
        }

        $booking->requested_start = null;
        $booking->payment_note = $action === 'approve_reschedule'
            ? 'Your reschedule request was approved.'
            : 'Your reschedule request was declined. Your original time is kept.';
        $booking->saveOrFail();
    }

    private function changeOwn(Request $request, int $appointment, callable $change): Appointment
    {
        $id = $request->user()->id;
        $record = Appointment::query()->where('customer_id', $id)->findOrFail($appointment);

        return DB::transaction(function () use ($record, $id, $change): Appointment {
            $shop = Shop::query()->lockForUpdate()->findOrFail($record->shop_id);
            $booking = Appointment::query()->where('customer_id', $id)->lockForUpdate()->findOrFail($record->id);
            $change($booking, $shop);

            return $booking;
        }, 3);
    }

    private function lockPeople(Shop $shop, ?int $customerId = null): void
    {
        $ids = $shop->members()->wherePivot('role', 'barber')->pluck('users.id')->all();

        if ($customerId !== null) {
            $ids[] = $customerId;
        }

        User::query()->whereKey(array_unique($ids))->orderBy('id')->lockForUpdate()->get(['id']);
    }

    private function findSlot(Shop $shop, array $data, ?int $ignore = null): array
    {
        $start = CarbonImmutable::parse($data['starts_at']);
        $local = $start->setTimezone($shop->opening_hours['timezone'] ?? 'Africa/Mogadishu');
        $result = $this->availability->lookup($shop, ['date' => $local->toDateString()] + $data, $ignore);

        foreach ($result['slots'] as $slot) {
            if (CarbonImmutable::parse($slot['starts_at'])->equalTo($start)) {
                return [$slot, $result['service']];
            }
        }

        abort(409, 'That time is no longer available. Check the available times again.');
    }

    private function ensurePayable(Appointment $booking): void
    {
        abort_unless($booking->status === 'confirmed'
            && in_array($booking->payment_status, ['awaiting', 'rejected'], true)
            && $booking->hold_until && $this->utc($booking, 'hold_until')->isFuture(),
            409, 'The payment window closed or the receipt was already submitted.');
    }

    private function deadline(CarbonImmutable $start): string
    {
        return min(CarbonImmutable::now('UTC')->addMinutes(20), $start)->toDateTimeString();
    }

    private function utc(Appointment $booking, string $field): CarbonImmutable
    {
        return CarbonImmutable::parse($booking->getRawOriginal($field), 'UTC');
    }

    private function extension(string $path): string
    {
        return pathinfo($path, PATHINFO_EXTENSION) ?: 'bin';
    }

    private function present(Appointment $booking, bool $staff = false): array
    {
        $payment = $booking->payment_status;
        if ($booking->status !== 'canceled' && in_array($payment, ['awaiting', 'rejected'], true)
            && $booking->hold_until && ! $this->utc($booking, 'hold_until')->isFuture()) {
            $payment = 'expired';
        }

        return [
            'id' => $booking->id,
            'shop' => $booking->shop->only(['name', 'slug']),
            'customer_name' => $booking->customer_name,
            'timezone' => $booking->shop->opening_hours['timezone'] ?? 'Africa/Mogadishu',
            'service' => $booking->service_name,
            'service_id' => $booking->service_id,
            'price_cents' => $booking->price_cents,
            'barber_id' => $booking->barber_id,
            'barber' => $booking->barber?->name,
            'chair_id' => $booking->chair_id,
            'chair' => collect($booking->shop->staff_settings['chairs']['items'] ?? [])
                ->firstWhere('id', $booking->chair_id)['name'] ?? null,
            'starts_at' => $this->utc($booking, 'starts_at')->toIso8601String(),
            'ends_at' => $this->utc($booking, 'ends_at')->toIso8601String(),
            'status' => $booking->status === 'confirmed' && $payment !== 'approved'
                ? ($payment === 'expired' ? 'expired' : 'pending')
                : $booking->status,
            'payment_status' => $payment,
            'payment_note' => $booking->payment_note,
            'payment_instructions' => $staff ? null : ($booking->payment_instructions_snapshot ?? $booking->shop->payment_instructions),
            'payment_reference' => $booking->payment_reference,
            'has_receipt' => $staff && $booking->payment_proof !== null,
            'hold_until' => $booking->hold_until ? $this->utc($booking, 'hold_until')->toIso8601String() : null,
            'requested_start' => $booking->requested_start ? $this->utc($booking, 'requested_start')->toIso8601String() : null,
        ];
    }
}

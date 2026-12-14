<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Shop;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingAvailabilityController extends Controller
{
    private const SLOT_MINUTES = 15;
    private const BOOKING_DAYS = 60;

    public function catalog(Shop $shop): JsonResponse
    {
        return response()->json(['data' => $this->options($shop)]);
    }

    public function slots(Request $request, Shop $shop): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'service_id' => ['required', 'uuid'],
            'barber_id' => ['nullable', 'integer', 'min:1'],
            'chair_id' => ['nullable', 'uuid'],
        ]);
        return response()->json(['data' => $this->lookup($shop, $data)]);
    }

    public function lookup(Shop $shop, array $data, ?int $ignoreId = null): array
    {
        $options = $this->options($shop);
        $timezone = $options['timezone'];
        $now = CarbonImmutable::now($timezone);
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $data['date'], $timezone);

        if ($date < $now->startOfDay() || $date > $now->startOfDay()->addDays(self::BOOKING_DAYS)) {
            throw ValidationException::withMessages(['date' => 'Choose a date from today through the next 60 days.']);
        }

        $service = collect($options['services'])->firstWhere('id', $data['service_id']);
        $barberIds = $this->selectIds($options['barbers'], isset($data['barber_id']) ? (int) $data['barber_id'] : null, 'barber_id');
        $chairIds = $this->selectIds($options['chairs'], $data['chair_id'] ?? null, 'chair_id');

        if ($service === null) {
            throw ValidationException::withMessages(['service_id' => 'Choose a service offered by this shop.']);
        }

        $hours = $shop->opening_hours['days'][$this->weekday($date)] ?? null;
        $slots = [];

        if ($hours && $chairIds && $barberIds) {
            $opens = $date->setTimeFromTimeString($hours['opens_at']);
            $closes = $date->setTimeFromTimeString($hours['closes_at']);
            $windows = $this->workingWindows($shop, $date, $barberIds);
            $activeChairs = array_column($options['chairs'], 'id');
            $bookings = $this->overlappingBookings($shop, $opens, $closes, array_keys($windows), $ignoreId);

            for ($start = $opens; $start < $closes; $start = $start->addUTCMinutes(self::SLOT_MINUTES)) {
                $end = $start->addUTCMinutes($service['minutes']);

                if ($start <= $now || $end > $closes) {
                    continue;
                }

                $startsAt = $start->timestamp;
                $endsAt = $end->timestamp;
                $busy = array_filter($bookings, fn (array $booking): bool => $booking['start'] < $endsAt && $booking['end'] > $startsAt);
                $availableBarbers = $this->availableBarbers($windows, $busy, $startsAt, $endsAt);
                $availableChairs = $this->availableChairs($activeChairs, $chairIds, $busy, $startsAt, $endsAt);

                if ($availableBarbers && $availableChairs) {
                    $slots[] = [
                        'starts_at' => $start->toIso8601String(),
                        'ends_at' => $end->toIso8601String(),
                        'barber_ids' => $availableBarbers,
                        'chair_ids' => $availableChairs,
                    ];
                }
            }
        }

        return [
            'date' => $data['date'],
            'timezone' => $timezone,
            'service' => $service,
            'slots' => $slots,
        ];
    }

    public function ensureChairCapacity(Shop $shop, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $chairs = collect($shop->staff_settings['chairs']['items'] ?? [])
            ->filter(fn (array $chair): bool => (bool) $chair['active'])->pluck('id')->all();

        if ($chairs) {
            $busy = $this->overlappingBookings($shop, $start, $end, [], null);
            abort_unless(
                $this->availableChairs($chairs, $chairs, $busy, $start->timestamp, $end->timestamp),
                409,
                'All chairs are occupied during this time.',
            );
        }
    }

    private function options(Shop $shop): array
    {
        abort_unless($shop->is_active, 404);
        $settings = $shop->staff_settings ?? [];
        $timezone = $shop->opening_hours['timezone'] ?? 'Africa/Mogadishu';
        $today = CarbonImmutable::today($timezone);

        return [
            'shop' => ['name' => $shop->name, 'slug' => $shop->slug],
            'timezone' => $timezone,
            'booking_enabled' => filled($shop->payment_instructions),
            'first_date' => $today->toDateString(),
            'last_date' => $today->addDays(self::BOOKING_DAYS)->toDateString(),
            'services' => collect($settings['services']['items'] ?? [])->map(fn (array $service): array => [
                'id' => $service['id'],
                'name' => $service['name'],
                'minutes' => (int) $service['minutes'],
                'price' => (float) $service['price'],
            ])->all(),
            'chairs' => collect($settings['chairs']['items'] ?? [])->filter(fn (array $chair): bool => (bool) $chair['active'])
                ->map(fn (array $chair): array => ['id' => $chair['id'], 'name' => $chair['name']])->values()->all(),
            'barbers' => $shop->members()->wherePivot('role', 'barber')->orderBy('users.name')
                ->get(['users.id', 'users.name'])->map(fn ($barber): array => [
                    'id' => $barber->id,
                    'name' => $barber->name,
                ])->all(),
        ];
    }

    private function selectIds(array $options, int|string|null $selected, string $field): array
    {
        $ids = array_column($options, 'id');

        if ($selected === null) {
            return $ids;
        }

        if (! in_array($selected, $ids, true)) {
            throw ValidationException::withMessages([$field => 'Choose an available option from this shop.']);
        }

        return [$selected];
    }

    private function weekday(CarbonImmutable $date): string
    {
        return Shop::WEEKDAYS[$date->dayOfWeekIso - 1];
    }

    private function workingWindows(Shop $shop, CarbonImmutable $date, array $barberIds): array
    {
        $windows = [];

        $schedule = $shop->staff_settings['shifts'] ?? [];
        $custom = array_map('intval', $schedule['custom_barber_ids'] ?? []);
        $shifts = $schedule['items'] ?? [];

        foreach ($barberIds as $id) {
            $today = array_filter($shifts, fn (array $shift): bool =>
                (int) $shift['barber_id'] === $id && $shift['day'] === $this->weekday($date));

            if (collect($today)->contains(fn (array $shift): bool => ($shift['mode'] ?? 'custom') === 'off')) {
                continue;
            }

            if (! $today && ! in_array($id, $custom, true)) {
                $hours = $shop->opening_hours['days'][$this->weekday($date)] ?? null;

                if ($hours) {
                    $windows[$id][] = [
                        $date->setTimeFromTimeString($hours['opens_at'])->timestamp,
                        $date->setTimeFromTimeString($hours['closes_at'])->timestamp,
                    ];
                }
            }

            foreach ([$date->subDay(), $date] as $day) {
                foreach ($shifts as $shift) {
                    if ((int) $shift['barber_id'] !== $id || $shift['day'] !== $this->weekday($day)
                        || ($shift['mode'] ?? 'custom') === 'off') {
                        continue;
                    }

                    $endDay = ($shift['ends_next_day'] ?? false) ? $day->addDay() : $day;
                    $windows[$id][] = [
                        $day->setTimeFromTimeString($shift['start'])->timestamp,
                        $endDay->setTimeFromTimeString($shift['end'])->timestamp,
                    ];
                }
            }
        }

        foreach ($windows as $id => $ranges) {
            usort($ranges, fn (array $left, array $right): int => $left[0] <=> $right[0]);
            $merged = [];

            foreach ($ranges as [$start, $end]) {
                $last = array_key_last($merged);
                if ($last !== null && $start <= $merged[$last][1]) {
                    $merged[$last][1] = max($end, $merged[$last][1]);
                } else {
                    $merged[] = [$start, $end];
                }
            }

            $windows[$id] = $merged;
        }

        return $windows;
    }

    private function overlappingBookings(Shop $shop, CarbonImmutable $opens, CarbonImmutable $closes, array $barberIds, ?int $ignoreId): array
    {
        return Appointment::query()
            ->where(fn ($query) => $query->where('shop_id', $shop->id)->orWhereIn('barber_id', $barberIds))
            ->blocking()
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where('starts_at', '<', $closes->utc()->toDateTimeString())
            ->where('ends_at', '>', $opens->utc()->toDateTimeString())
            ->get(['shop_id', 'barber_id', 'chair_id', 'starts_at', 'ends_at'])
            ->map(fn (Appointment $appointment): array => [
                'local' => (int) $appointment->shop_id === (int) $shop->id,
                'barber' => $appointment->barber_id === null ? null : (int) $appointment->barber_id,
                'chair' => $appointment->chair_id,
                'start' => CarbonImmutable::parse($appointment->getRawOriginal('starts_at'), 'UTC')->timestamp,
                'end' => CarbonImmutable::parse($appointment->getRawOriginal('ends_at'), 'UTC')->timestamp,
            ])->all();
    }

    private function availableBarbers(array $windows, array $busy, int $start, int $end): array
    {
        $busyIds = array_column($busy, 'barber');
        $available = [];

        foreach ($windows as $barberId => $ranges) {
            if (in_array($barberId, $busyIds, true)) {
                continue;
            }

            foreach ($ranges as [$shiftStart, $shiftEnd]) {
                if ($shiftStart <= $start && $shiftEnd >= $end) {
                    $available[] = $barberId;
                    break;
                }
            }
        }

        return $available;
    }

    private function availableChairs(array $active, array $selected, array $busy, int $start, int $end): array
    {
        $events = [];
        $occupiedChairs = [];

        foreach ($busy as $booking) {
            if (! $booking['local']) {
                continue;
            }

            $from = max($start, $booking['start']);
            $until = min($end, $booking['end']);
            $events[$from] = ($events[$from] ?? 0) + 1;
            $events[$until] = ($events[$until] ?? 0) - 1;

            if ($booking['chair'] !== null) {
                $occupiedChairs[] = $booking['chair'];
            }
        }

        ksort($events);
        $occupied = 0;

        foreach ($events as $change) {
            $occupied += $change;
            if ($occupied >= count($active)) {
                return [];
            }
        }

        return array_values(array_diff($selected, $occupiedChairs));
    }
}

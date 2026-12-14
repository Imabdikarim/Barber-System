<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ShopStaffSettingsController extends Controller
{
    public function show(Shop $shop, string $section): JsonResponse
    {
        return response()->json(['data' => $this->section($shop, $section)]);
    }

    public function update(Request $request, Shop $shop, string $section): JsonResponse
    {
        $rules = match ($section) {
            'chairs' => [
                'items.*.id' => ['sometimes', 'uuid', 'distinct'],
                'items.*' => ['required', 'array:id,name,active'],
                'items.*.name' => ['required', 'string', 'max:100'],
                'items.*.active' => ['required', 'boolean'],
            ],
            'shifts' => [
                'items.*' => ['required', 'array:barber_id,day,start,end,ends_next_day,mode'],
                'items.*.barber_id' => ['required', 'integer', 'min:1'],
                'items.*.day' => ['required', Rule::in(Shop::WEEKDAYS)],
                'custom_barber_ids' => ['sometimes', 'array', 'list', 'max:100'],
                'custom_barber_ids.*' => ['required', 'integer', 'distinct', 'min:1'],
                'items.*.mode' => ['sometimes', 'in:custom,off'],
                'items.*.start' => ['exclude_if:items.*.mode,off', 'required', 'date_format:H:i'],
                'items.*.end' => ['exclude_if:items.*.mode,off', 'required', 'date_format:H:i'],
                'items.*.ends_next_day' => ['sometimes', 'boolean:strict'],
            ],
            'services' => [
                'items.*.id' => ['sometimes', 'uuid', 'distinct'],
                'items.*' => ['required', 'array:id,name,minutes,price'],
                'items.*.name' => ['required', 'string', 'max:100'],
                'items.*.minutes' => ['required', 'integer', 'between:1,1440'],
                'items.*.price' => ['required', 'numeric', 'decimal:0,2', 'between:0,99999.99'],
            ],
        };

        $data = $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'items' => ['present', 'array', 'list', 'max:100'],
            ...$rules,
        ]);

        $result = DB::transaction(function () use ($shop, $section, $data): array {
            $lockedShop = Shop::query()->lockForUpdate()->findOrFail($shop->id);
            Gate::authorize('manage-shop', $lockedShop);

            $current = $this->section($lockedShop, $section);
            abort_if(
                $current['version'] !== (int) $data['version'],
                409,
                'These settings changed since you opened them. Reload to see the latest version.',
            );

            if ($section === 'shifts') {
                $custom = $data['custom_barber_ids'] ?? $current['custom_barber_ids'] ?? [];
                $this->validateShifts($lockedShop, $data['items'], $custom);
            } else {
                $data['items'] = $this->withResourceIds($data['items'], $current['items']);
            }

            $settings = $lockedShop->staff_settings ?? [];
            $settings[$section] = [
                'version' => $current['version'] + 1,
                'items' => $data['items'],
            ];
            if ($section === 'shifts') {
                $settings[$section]['custom_barber_ids'] = array_map('intval', $custom);
            }

            $lockedShop->forceFill(['staff_settings' => $settings])->saveOrFail();

            return $settings[$section];
        }, 3);

        return response()->json(['data' => $result]);
    }

    private function section(Shop $shop, string $section): array
    {
        return $shop->staff_settings[$section] ?? ['version' => 0, 'items' => []];
    }

    private function withResourceIds(array $items, array $current): array
    {
        $ids = array_column($current, 'id');

        foreach ($items as $index => $item) {
            if (isset($item['id']) && ! in_array($item['id'], $ids, true)) {
                throw ValidationException::withMessages([
                    "items.$index.id" => 'This item does not belong to the shop. Reload the settings.',
                ]);
            }

            $items[$index]['id'] ??= (string) Str::uuid();
        }

        return $items;
    }

    private function validateShifts(Shop $shop, array $shifts, array $custom): void
    {
        $barberIds = $shop->members()
            ->wherePivot('role', 'barber')
            ->pluck('users.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        if (array_diff($custom, $barberIds)) {
            throw ValidationException::withMessages(['custom_barber_ids' => 'Choose barbers on this shop’s team.']);
        }

        $daysOff = [];
        foreach ($shifts as $shift) {
            if (($shift['mode'] ?? 'custom') === 'off') {
                $daysOff[$shift['barber_id']][$shift['day']] = true;
            }
        }

        foreach ($shifts as $index => $shift) {
            if (! in_array((int) $shift['barber_id'], $barberIds, true)) {
                throw ValidationException::withMessages([
                    "items.$index.barber_id" => 'Choose a barber on this shop’s team.',
                ]);
            }

            if (($shift['mode'] ?? 'custom') === 'off') {
                continue;
            }

            if (isset($daysOff[$shift['barber_id']][$shift['day']])) {
                throw ValidationException::withMessages([
                    "items.$index.day" => 'Remove the custom shift or the day off. They cannot share the same day.',
                ]);
            }

            $endsNextDay = $shift['ends_next_day'] ?? false;
            $invalid = $endsNextDay
                ? $shift['end'] >= $shift['start']
                : $shift['end'] <= $shift['start'];

            if ($invalid) {
                throw ValidationException::withMessages([
                    "items.$index.end" => $endsNextDay
                        ? 'An overnight shift must be shorter than 24 hours.'
                        : 'Choose a later end time or select Ends next day.',
                ]);
            }
        }
    }
}

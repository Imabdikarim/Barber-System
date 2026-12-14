<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
                'items.*' => ['required', 'array:name,active'],
                'items.*.name' => ['required', 'string', 'max:100'],
                'items.*.active' => ['required', 'boolean'],
            ],
            'shifts' => [
                'items.*' => ['required', 'array:barber_id,day,start,end,ends_next_day'],
                'items.*.ends_next_day' => ['sometimes', 'boolean:strict'],
                'items.*.barber_id' => ['required', 'integer', 'min:1'],
                'items.*.day' => ['required', Rule::in(Shop::WEEKDAYS)],
                'items.*.start' => ['required', 'date_format:H:i'],
                'items.*.end' => ['required', 'date_format:H:i'],
            ],
            'services' => [
                'items.*' => ['required', 'array:name,minutes,price'],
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
                $this->validateShifts($lockedShop, $data['items']);
            }

            $settings = $lockedShop->staff_settings ?? [];
            $settings[$section] = [
                'version' => $current['version'] + 1,
                'items' => $data['items'],
            ];
            $lockedShop->forceFill(['staff_settings' => $settings])->saveOrFail();

            return $settings[$section];
        }, 3);

        return response()->json(['data' => $result]);
    }

    private function section(Shop $shop, string $section): array
    {
        return $shop->staff_settings[$section] ?? ['version' => 0, 'items' => []];
    }

    private function validateShifts(Shop $shop, array $shifts): void
    {
        $barberIds = $shop->members()
            ->wherePivot('role', 'barber')
            ->pluck('users.id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        foreach ($shifts as $index => $shift) {
            if (! in_array((int) $shift['barber_id'], $barberIds, true)) {
                throw ValidationException::withMessages([
                    "items.$index.barber_id" => 'Choose a barber on this shop’s team.',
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

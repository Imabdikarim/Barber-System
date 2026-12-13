<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ShopOpeningHoursController extends Controller
{
    public function show(Shop $shop): JsonResponse
    {
        return response()->json(['data' => $this->schedule($shop)]);
    }

    public function update(Request $request, Shop $shop): JsonResponse
    {
        $weekdays = implode(',', Shop::WEEKDAYS);
        $rules = [
            'timezone' => ['required', 'timezone:all'],
            'days' => ['required', 'array:'.$weekdays, 'required_array_keys:'.$weekdays],
        ];

        foreach (Shop::WEEKDAYS as $day) {
            $key = 'days.'.$day;
            $rules[$key] = ['nullable', 'array:opens_at,closes_at'];

            if ($request->input($key) !== null) {
                $rules[$key.'.opens_at'] = ['required', 'date_format:H:i'];
                $rules[$key.'.closes_at'] = ['required', 'date_format:H:i'];
            }
        }

        $data = $request->validate($rules);

        foreach ($data['days'] as $day => $hours) {
            if ($hours !== null && $hours['closes_at'] <= $hours['opens_at']) {
                throw ValidationException::withMessages([
                    'days.'.$day.'.closes_at' => ucfirst($day).' must close after it opens.',
                ]);
            }
        }

        $shop = DB::transaction(function () use ($shop, $data): Shop {
            $lockedShop = Shop::query()->lockForUpdate()->findOrFail($shop->id);
            Gate::authorize('manage-shop', $lockedShop);
            $lockedShop->forceFill(['opening_hours' => $data])->saveOrFail();

            return $lockedShop;
        }, 3);

        return response()->json(['data' => $this->schedule($shop)]);
    }

    private function schedule(Shop $shop): array
    {
        return [
            'configured' => $shop->opening_hours !== null,
            ...($shop->opening_hours ?? [
                'timezone' => 'Africa/Mogadishu',
                'days' => array_fill_keys(Shop::WEEKDAYS, null),
            ]),
        ];
    }
}
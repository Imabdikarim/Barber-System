<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StaffShopController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $shops = $request->user()->activeShops()
            ->orderBy('shops.name')
            ->get(['shops.id', 'shops.name', 'shops.slug'])
            ->map(fn (Shop $shop): array => [
                'id' => $shop->id,
                'name' => $shop->name,
                'slug' => $shop->slug,
                'role' => $shop->pivot->role,
            ]);

        return response()->json(['data' => $shops]);
    }

    public function team(Shop $shop): JsonResponse
    {
        $members = $shop->members()
            ->orderBy('users.name')
            ->get(['users.id', 'users.name'])
            ->map(fn (User $member): array => [
                'id' => $member->id,
                'name' => $member->name,
                'role' => $member->pivot->role,
            ]);

        return response()->json(['data' => $members]);
    }

    public function appointments(Request $request, Shop $shop): JsonResponse
    {
        $user = $request->user();
        $appointments = Appointment::query()->where('shop_id', $shop->id)
            ->where(fn ($query) => $query->whereNull('payment_status')->orWhere('payment_status', 'approved'));

        if ($user->cannot('manage-shop', $shop)) {
            $appointments->where('barber_id', $user->id);
        }

        return response()->json(
            $appointments->orderBy('starts_at')->orderBy('id')->simplePaginate(25, [
                'id', 'barber_id', 'customer_name', 'service_name', 'starts_at', 'ends_at', 'status',
            ]),
        );
    }
}

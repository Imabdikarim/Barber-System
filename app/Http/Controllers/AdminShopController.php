<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\ShopOwnerInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminShopController extends Controller
{
    public function index(): JsonResponse
    {
        $shops = Shop::query()
            ->select(['id', 'name', 'slug', 'is_active', 'created_at'])
            ->withCount('members')
            ->withExists([
                'members as has_owner' => fn ($query) => $query->where('shop_memberships.role', 'owner'),
            ])
            ->latest('id')
            ->paginate(15);

        $invitations = ShopOwnerInvitation::query()
            ->whereIn('shop_id', $shops->getCollection()->modelKeys())
            ->get()
            ->keyBy('shop_id');

        $shops->through(function (Shop $shop) use ($invitations): array {
            $invitation = $invitations->get($shop->id);

            return [
                ...$shop->toArray(),
                'owner_invitation' => $invitation ? [
                    'email' => $invitation->email,
                    'status' => $invitation->status(),
                ] : null,
            ];
        });

        return response()->json($shops);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/'],
        ]);

        $slug = $data['slug'] ?? Str::slug($data['name']);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'slug' => 'Enter a URL slug using lowercase letters or numbers.',
            ]);
        }

        $shop = Shop::query()->createOrFirst(['slug' => $slug], ['name' => $data['name']]);

        if (! $shop->wasRecentlyCreated) {
            throw ValidationException::withMessages([
                'slug' => 'That slug is already in use. Enter a different one.',
            ]);
        }

        return response()->json([
            'data' => $shop->fresh()->loadCount('members'),
        ], 201);
    }
}
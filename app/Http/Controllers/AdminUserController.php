<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminUserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::query()
            ->select(['id', 'name', 'email', 'is_admin'])
            ->with('shops:id,name')
            ->latest('id')
            ->paginate(15)
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_admin' => $user->is_admin,
                'shops' => $user->shops->map(fn (Shop $shop): array => [
                    'id' => $shop->id,
                    'name' => $shop->name,
                    'role' => $shop->pivot->role,
                ]),
            ]);

        return response()->json($users);
    }
}
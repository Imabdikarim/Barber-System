<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShopWorkspaceController extends Controller
{
    public function __invoke(Request $request): View
    {
        $shops = $request->user()->activeShops()->orderBy('shops.name')->get();

        abort_if($shops->isEmpty(), 403);

        return view('app', [
            'workspaceShops' => $shops->map(fn (Shop $shop): array => [
                'id' => $shop->id,
                'name' => $shop->name,
                'role' => $shop->pivot->role,
            ])->all(),
        ]);
    }
}
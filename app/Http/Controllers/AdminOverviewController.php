<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminOverviewController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $start = now()->startOfDay()->subDays(6);
        $end = $start->copy()->addDays(7);

        $shopCounts = Shop::query()->toBase()
            ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN is_active = ? THEN 1 END) AS active', [true])
            ->first();

        $newShops = $this->dailyCounts(Shop::query()->toBase(), $start, $end);
        $newUsers = $this->dailyCounts(User::query()->toBase(), $start, $end);

        $activity = collect(range(0, 6))->map(function (int $offset) use ($start, $newShops, $newUsers): array {
            $day = $start->copy()->addDays($offset)->toDateString();

            return [
                'date' => $day,
                'shops' => (int) $newShops->get($day, 0),
                'users' => (int) $newUsers->get($day, 0),
            ];
        });

        $recentShops = Shop::query()
            ->select(['id', 'name', 'slug', 'is_active', 'created_at'])
            ->withCount('members')
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get();

        return response()->json([
            'totals' => [
                'shops' => (int) $shopCounts->total,
                'active_shops' => (int) $shopCounts->active,
                'users' => User::query()->count(),
                'owners' => DB::table('shop_memberships')
                    ->where('role', 'owner')
                    ->distinct()
                    ->count('user_id'),
            ],
            'activity' => $activity,
            'recent_shops' => $recentShops,
            'updated_at' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    /** @return Collection<string, int> */
    private function dailyCounts(Builder $query, CarbonInterface $start, CarbonInterface $end): Collection
    {
        return $query->where('created_at', '>=', $start)
            ->where('created_at', '<', $end)
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'day');
    }
}
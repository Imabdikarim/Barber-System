<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ShopBookingSettingsController extends Controller
{
    public function directory(Request $request): JsonResponse
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        $shops = Shop::query()
            ->select(['name', 'slug', 'opening_hours', 'staff_settings', 'payment_instructions'])
            ->where('is_active', true)
            ->where('booking_listed', true)
            ->when(filled($data['search'] ?? null), fn ($query) => $query->whereLike('name', '%'.$data['search'].'%'))
            ->withCount([
                'members as barbers_count' => fn ($query) => $query->where('shop_memberships.role', 'barber'),
            ])
            ->orderBy('name')->orderBy('id')
            ->simplePaginate(24);

        return response()->json($shops->through(fn (Shop $shop): array => [
            'name' => $shop->name,
            'slug' => $shop->slug,
            'timezone' => $shop->opening_hours['timezone'] ?? null,
            'opening_hours' => $shop->opening_hours['days'] ?? null,
            'booking_enabled' => filled($shop->payment_instructions),
            'barber_count' => (int) $shop->barbers_count,
            'services' => collect($shop->staff_settings['services']['items'] ?? [])
                ->map(fn (array $service): array => [
                    'name' => $service['name'],
                    'minutes' => (int) $service['minutes'],
                    'price' => (float) $service['price'],
                ])->all(),
        ]));
    }

    public function show(Shop $shop): JsonResponse
    {
        return response()->json(['data' => $this->settings($shop)]);
    }

    public function update(Request $request, Shop $shop): JsonResponse
    {
        $data = $request->validate([
            'booking_listed' => ['required', 'boolean:strict'],
            'payment_instructions' => ['nullable', 'string', 'max:2000'],
        ]);

        $shop = DB::transaction(function () use ($shop, $data): Shop {
            $locked = Shop::query()->lockForUpdate()->findOrFail($shop->id);
            Gate::authorize('manage-shop', $locked);
            $locked->forceFill([
                'booking_listed' => $data['booking_listed'],
                'payment_instructions' => $data['payment_instructions'] ?? null,
            ])->saveOrFail();

            return $locked;
        }, 3);

        return $this->show($shop);
    }

    public function invite(Request $request, Shop $shop): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $link = $this->link($shop);

        try {
            Mail::raw(
                "You can book your next visit to {$shop->name} here:\n\n{$link}",
                fn (Message $message) => $message->to($data['email'])->subject('Book your next barber visit'),
            );
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return response()->json(['message' => 'Email delivery failed. Try again or copy the booking link.'], 502);
        }

        return response()->json(['message' => 'Customer booking link sent.']);
    }

    private function settings(Shop $shop): array
    {
        return [
            'booking_listed' => (bool) $shop->booking_listed,
            'payment_instructions' => $shop->payment_instructions,
            'booking_url' => $this->link($shop),
        ];
    }

    private function link(Shop $shop): string
    {
        return rtrim(config('booking.customer_app_url'), '/').'/shops/'.rawurlencode($shop->slug);
    }
}
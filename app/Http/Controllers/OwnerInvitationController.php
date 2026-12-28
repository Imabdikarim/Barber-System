<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\ShopOwnerInvitation;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class OwnerInvitationController extends Controller
{
    public function send(Request $request, Shop $shop): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[1-9][0-9]{7,14}$/'],
        ]);

        $email = Str::lower($data['email']);
        $phone = ltrim($data['phone'], '+');
        $token = Str::random(64);

        $link = route('owner-invitations.show', [
            'token' => $token,
        ]);

        DB::transaction(function () use ($shop, $email, $token): void {
            $lockedShop = Shop::query()
                ->lockForUpdate()
                ->findOrFail($shop->id);

            $this->ensureCanInvite($lockedShop);

            ShopOwnerInvitation::updateOrCreate(
                ['shop_id' => $lockedShop->id],
                [
                    'email' => $email,
                    'token_hash' => hash('sha256', $token),
                    'expires_at' => now()->addDays(2),
                    'accepted_at' => null,
                ]
            );
        }, 3);

        $message = "Hello!\n\n"
            . "You have been invited to own {$shop->name} on Barber System.\n\n"
            . "Accept your invitation within 48 hours using the link below:\n"
            . "{$link}\n\n"
            . "Welcome to Barber System!";

        $whatsappUrl = "https://wa.me/{$phone}?text="
            . rawurlencode($message);

        return response()->json([
            'message' => 'Owner invitation created successfully.',
            'invite_url' => $link,
            'whatsapp_url' => $whatsappUrl,
        ]);
    }

    public function show(string $token): View
    {
        $invite = $this->pending($token)->firstOrFail();
        $shop = Shop::findOrFail($invite->shop_id);

        $this->ensureCanInvite($shop);

        return view('owner-invitation', [
            'invite' => $invite,
            'shop' => $shop,
            'existingUser' => User::where('email', $invite->email)->exists(),
            'accepted' => false,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->pending($token)->firstOrFail();

        DB::transaction(function () use ($request, $token, $invitation): void {
            $shop = Shop::query()
                ->lockForUpdate()
                ->findOrFail($invitation->shop_id);

            $invite = $this->pending($token)
                ->where('shop_id', $shop->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->ensureCanInvite($shop);

            $user = User::where('email', $invite->email)->first();

            if (! $user) {
                $data = $request->validate([
                    'name' => ['required', 'string', 'max:120'],
                    'password' => [
                        'bail',
                        'required',
                        'string',
                        'confirmed',
                        Password::min(6),
                        function (
                            string $attribute,
                            string $value,
                            Closure $fail
                        ): void {
                            if (strlen($value) > 72) {
                                $fail('The password may not exceed 72 bytes.');
                            }
                        },
                    ],
                ]);

                $user = User::firstOrCreate(
                    ['email' => $invite->email],
                    [
                        'name' => $data['name'],
                        'password' => $data['password'],
                    ]
                );
            }

            $shop->members()->syncWithoutDetaching([
                $user->id => ['role' => 'owner'],
            ]);

            $invite->update(['accepted_at' => now()]);
        }, 3);

        return to_route('owner-invitations.accepted');
    }

    public function accepted(): View
    {
        return view('owner-invitation', [
            'accepted' => true,
        ]);
    }

    /** @return Builder<ShopOwnerInvitation> */
    private function pending(string $token): Builder
    {
        return ShopOwnerInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now());
    }

    private function ensureCanInvite(Shop $shop): void
    {
        abort_unless(
            $shop->is_active,
            409,
            'Enable this shop before inviting an owner.'
        );

        abort_if(
            $shop->members()->wherePivot('role', 'owner')->exists(),
            409,
            'This shop already has an owner.'
        );
    }
}
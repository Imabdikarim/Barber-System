<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class BarberInvitationController extends Controller
{
    public function send(Request $request, Shop $shop): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'phone' => [
                'nullable',
                'string',
                'regex:/^\+?[1-9][0-9]{7,14}$/',
            ],
        ]);

        $email = Str::lower($data['email']);
        $phone = ltrim($data['phone'] ?? '', '+');
        $token = Str::random(64);
        $owner = $request->user();

        DB::transaction(function () use ($shop, $owner, $email, $token): void {
            $lockedShop = Shop::query()
                ->lockForUpdate()
                ->findOrFail($shop->id);

            Gate::forUser($owner)->authorize('manage-shop', $lockedShop);

            abort_unless($lockedShop->is_active, 409, 'This shop is inactive.');

            abort_if(
                $lockedShop->members()
                    ->where('users.email', $email)
                    ->exists(),
                409,
                'This email is already on the shop team.',
            );

            DB::table('shop_barber_invitations')->upsert([[
                'shop_id' => $lockedShop->id,
                'email' => $email,
                'invited_by' => $owner->id,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(2),
                'created_at' => now(),
                'updated_at' => now(),
            ]], ['shop_id', 'email'], [
                'invited_by',
                'token_hash',
                'expires_at',
                'updated_at',
            ]);
        }, 3);

        $link = rtrim(config('app.url'), '/')
            . route('barber-invitations.show', [
                'token' => $token,
            ], false);

        $message = "Hello!\n\n"
            . "You have been invited to join {$shop->name} as a barber on Barber System.\n\n"
            . "Accept your invitation within 48 hours using the link below:\n"
            . "{$link}\n\n"
            . "Welcome to Barber System!";

        $whatsappUrl = "https://wa.me/{$phone}?text="
            . rawurlencode($message);

        return response()->json([
            'message' => 'Barber invitation created successfully.',
            'invite_url' => $link,
            'whatsapp_url' => $whatsappUrl,
        ]);
    }

    public function show(string $token): View
    {
        $invite = $this->pending($token)->first();

        abort_unless($invite, 404);

        $shop = Shop::findOrFail($invite->shop_id);

        $this->authorizeInvitation($shop, $invite->invited_by);

        return view('barber-invitation', [
            'accepted' => false,
            'shop' => $shop,
            'email' => $invite->email,
            'existingUser' => User::where(
                'email',
                $invite->email
            )->exists(),
        ]);
    }

    public function accept(
        Request $request,
        string $token
    ): RedirectResponse {
        $pending = $this->pending($token)->first();

        abort_unless($pending, 404);

        try {
            DB::transaction(function () use (
                $request,
                $token,
                $pending
            ): void {
                $shop = Shop::query()
                    ->lockForUpdate()
                    ->findOrFail($pending->shop_id);

                $invite = $this->pending($token)
                    ->lockForUpdate()
                    ->first();

                abort_unless($invite, 404);

                $this->authorizeInvitation(
                    $shop,
                    $invite->invited_by
                );

                $user = User::where('email', $invite->email)
                    ->lockForUpdate()
                    ->first();

                if ($user) {
                    $data = $request->validate([
                        'password' => [
                            'required',
                            'string',
                            'max:255',
                        ],
                    ]);

                    try {
                        $matches = Hash::check(
                            $data['password'],
                            $user->getAuthPassword()
                        );
                    } catch (\RuntimeException) {
                        throw ValidationException::withMessages([
                            'password' => 'This account needs a password reset before it can accept the invitation.',
                        ]);
                    }

                    if (! $matches) {
                        throw ValidationException::withMessages([
                            'password' => 'The password is incorrect.',
                        ]);
                    }
                } else {
                    $data = $request->validate([
                        'name' => [
                            'required',
                            'string',
                            'max:120',
                        ],
                        'password' => [
                            'bail',
                            'required',
                            'string',
                            'confirmed',
                            Password::min(8),
                            function (
                                string $attribute,
                                string $value,
                                Closure $fail
                            ): void {
                                if (strlen($value) > 72) {
                                    $fail(
                                        'The password may not exceed 72 bytes.'
                                    );
                                }
                            },
                        ],
                    ]);

                    $user = User::create([
                        'email' => $invite->email,
                    ] + $data);
                }

                if (! $shop->members()->whereKey($user->id)->exists()) {
                    $shop->members()->attach($user->id, [
                        'role' => 'barber',
                    ]);
                }

                DB::table('shop_barber_invitations')
                    ->where('id', $invite->id)
                    ->delete();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'Please reopen the invitation and try again.',
            ]);
        }

        return to_route('barber-invitations.accepted');
    }

    public function accepted(): View
    {
        return view('barber-invitation', [
            'accepted' => true,
        ]);
    }

    private function pending(string $token): Builder
    {
        return DB::table('shop_barber_invitations')
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now());
    }

    private function authorizeInvitation(
        Shop $shop,
        int $inviterId
    ): void {
        abort_unless(
            $shop->is_active
                && $shop->members()
                    ->whereKey($inviterId)
                    ->wherePivot('role', 'owner')
                    ->exists(),
            404,
        );
    }
}
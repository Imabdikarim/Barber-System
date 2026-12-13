<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;

class SessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $this->credentials($request);

        if (! Auth::attemptWhen(
            $credentials,
            fn (User $user): bool => $user->is_admin,
        )) {
            throw ValidationException::withMessages([
                'email' => 'The email or password is incorrect.',
            ]);
        }

        $request->session()->regenerate();

        return redirect('/admin');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    public function apiStore(Request $request): JsonResponse
    {
        $credentials = $this->credentials($request);
        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! $this->passwordMatches($credentials['password'], $user) || ! $user->canSignIn()) {
            return response()->json([
                'message' => 'Invalid credentials or no active access.',
            ], 401);
        }

        $token = $user->createToken(
            'barber-api',
            ['account:read', 'shops:read', 'appointments:write', 'shop-settings:write'],
            now()->addHours(2),
        );

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user' => $this->profile($user),
        ]);
    }

    public function apiShow(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->tokenCan('account:read') && $user->canSignIn(), 403);

        return response()->json(['user' => $this->profile($user)]);
    }

    public function apiDestroy(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();

        abort_unless($token instanceof PersonalAccessToken, 401);

        $token->delete();

        return response()->noContent();
    }

    /** @return array{email: string, password: string} */
    private function credentials(Request $request): array
    {
        return $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
    }

    private function passwordMatches(string $password, User $user): bool
    {
        try {
            return Hash::check($password, $user->getAuthPassword());
        } catch (RuntimeException $exception) {
            report($exception);

            return false;
        }
    }

    private function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => $user->is_admin,
            'shops' => $user->activeShops()->get()->map(fn (Shop $shop): array => [
                'id' => $shop->id,
                'name' => $shop->name,
                'role' => $shop->pivot->role,
            ])->all(),
        ];
    }
}
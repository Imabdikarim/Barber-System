<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use RuntimeException;

class CustomerSessionController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['bail', 'required', 'string', 'confirmed', Password::min(12),
                function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72) {
                        $fail('The password may not exceed 72 bytes.');
                    }
                },
            ],
        ]);
        $data['email'] = Str::lower($data['email']);

        try {
            return $this->session(User::create($data), 201);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'This email already has an account. Sign in instead.']);
        }
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $user = User::where('email', Str::lower($data['email']))->first();

        try {
            $matches = $user && Hash::check($data['password'], $user->getAuthPassword());
        } catch (RuntimeException) {
            $matches = false;
        }

        abort_unless($matches, 401, 'The email or password is incorrect.');

        return $this->session($user);
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => $request->user()->only(['id', 'name', 'email'])]);
    }

    public function logout(Request $request): Response
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken, 401);
        $token->delete();

        return response()->noContent();
    }

    private function session(User $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken('customer-booking', ['customer:book'], now()->addHours(8))->plainTextToken,
            'user' => $user->only(['id', 'name', 'email']),
        ], $status);
    }
}

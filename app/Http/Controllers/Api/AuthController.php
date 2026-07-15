<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        // Passwordless by design (no auth flow was specified beyond "as a
        // user"); LoginRequest's exists:users,email rule already guarantees
        // this lookup succeeds, so firstOrFail() here never actually fails.
        $user = User::where('email', $request->string('email'))->firstOrFail();

        return $this->tokenResponse($user);
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        // Passwordless by design (see login()) — the password column is
        // still NOT NULL on the users table, so it's filled with a random
        // value the user will never need or use.
        $user = User::create([
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'password' => Hash::make(Str::random(32)),
        ]);

        // create() doesn't reflect the users table's DB-level defaults
        // (points=0 etc.) back onto the in-memory model, so refresh it.
        return $this->tokenResponse($user->refresh(), 201);
    }

    public function logout(Request $request): JsonResponse
    {
        // Revokes only the token used for this request, not every token the
        // user holds, so other logged-in sessions/devices stay signed in.
        $request->user()->currentAccessToken()->delete();

        return response()->json([], 204);
    }

    private function tokenResponse(User $user, int $status = 200): JsonResponse
    {
        $token = $user->createToken('login')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'points' => $user->points,
                'current_badge' => $user->current_badge,
            ],
        ], $status);
    }
}

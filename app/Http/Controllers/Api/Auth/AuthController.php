<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\ReferralResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $referrer = ! empty($data['ref']) ? User::where('referral_code', $data['ref'])->first() : null;

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password_hash' => $data['password'],
            'role' => 'cliente',
            'provider' => 'local',
            'status' => 'activo',
            'referral_code' => $this->generateReferralCode(),
            'referred_by_user_id' => $referrer?->id,
        ]);

        $user->sendEmailVerificationNotification();

        return $this->sessionResponse($user, Response::HTTP_CREATED);
    }

    private function generateReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->password_hash || ! Hash::check($data['password'], $user->password_hash)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales no son válidas.'],
            ]);
        }

        if ($user->status === 'suspendido') {
            throw ValidationException::withMessages([
                'email' => ['Esta cuenta está suspendida. Contacta a soporte.'],
            ]);
        }

        return $this->sessionResponse($user);
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function referrals(Request $request): AnonymousResourceCollection
    {
        $referrals = $request->user()->referrals()->latest()->get();

        return ReferralResource::collection($referrals);
    }

    private function sessionResponse(User $user, int $status = Response::HTTP_OK): JsonResponse
    {
        $token = $user->createToken('sonmarket')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ], $status);
    }
}

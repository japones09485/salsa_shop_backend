<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class SocialAuthController extends Controller
{
    public function redirect(string $provider): RedirectResponse
    {
        return Socialite::driver($provider)->stateless()->redirect();
    }

    public function callback(string $provider): RedirectResponse
    {
        $frontendUrl = config('app.frontend_url');

        try {
            $socialUser = Socialite::driver($provider)->stateless()->user();
        } catch (Throwable $e) {
            Log::error("OAuth {$provider} callback failed", [
                'message' => $e->getMessage(),
                'exception' => get_class($e),
            ]);

            return redirect()->away("{$frontendUrl}/auth/login?error=oauth_failed");
        }

        $user = User::where('provider', $provider)
            ->where('provider_id', $socialUser->getId())
            ->first();

        // Same email already registered locally: link this provider to that account.
        $user ??= User::where('email', $socialUser->getEmail())->first();

        if ($user) {
            if ($user->status === 'suspendido') {
                return redirect()->away("{$frontendUrl}/auth/login?error=account_suspended");
            }

            $user->forceFill([
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                // Google/Facebook already confirmed this address belongs to the user.
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();
        } else {
            $user = User::create([
                'name' => $socialUser->getName() ?: $socialUser->getNickname() ?: $socialUser->getEmail(),
                'email' => $socialUser->getEmail(),
                'role' => 'cliente',
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'status' => 'activo',
                'email_verified_at' => now(),
                'referral_code' => $this->generateReferralCode(),
            ]);
        }

        $token = $user->createToken('sonmarket')->plainTextToken;

        return redirect()->away("{$frontendUrl}/auth/callback?token={$token}");
    }

    private function generateReferralCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }
}

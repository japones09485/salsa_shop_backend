<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $frontend = rtrim(config('app.frontend_url'), '/');

        if (! $request->hasValidSignature()) {
            return redirect($frontend . '/auth/verificar-email?status=invalid');
        }

        $user = User::find($id);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect($frontend . '/auth/verificar-email?status=invalid');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect($frontend . '/auth/verificar-email?status=already');
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        return redirect($frontend . '/auth/verificar-email?status=success');
    }

    public function resend(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Tu correo ya está verificado.']);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => 'Te enviamos un nuevo correo de verificación.']);
    }
}

<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetController extends Controller
{
    public function forgot(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink(['email' => $data['email']]);

        // Always the same response, regardless of whether the email exists,
        // so this endpoint can't be used to check which emails are registered.
        return response()->json([
            'message' => 'Si el correo existe, te enviamos un link para restablecer la contraseña.',
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $status = Password::reset(
            $data,
            function (User $user, string $password) {
                $user->forceFill(['password_hash' => $password])->save();
                $user->tokens()->delete();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => $this->friendlyMessage($status),
            ], 422);
        }

        return response()->json(['message' => 'Tu contraseña quedó actualizada. Ya podés iniciar sesión.']);
    }

    private function friendlyMessage(string $status): string
    {
        return match ($status) {
            Password::INVALID_TOKEN => 'Este link ya no es válido o venció. Solicita uno nuevo.',
            Password::INVALID_USER => 'No encontramos una cuenta con ese correo.',
            default => 'No pudimos restablecer tu contraseña. Intenta de nuevo.',
        };
    }
}

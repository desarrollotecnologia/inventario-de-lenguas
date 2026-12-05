<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\PasswordResetByUsername;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request, PasswordResetByUsername $resets): RedirectResponse
    {
        $validated = $request->validate(
            [
                'username' => ['required', 'string', 'max:191'],
            ],
            [
                'username.required' => 'Indique su nombre de usuario.',
            ],
        );

        $username = Str::lower(trim($validated['username']));
        $fallback = 'Si el usuario existe, está activo y tiene correo registrado, enviamos un enlace para restablecer la contraseña. Revise su bandeja (y spam).';

        $throttleKey = 'pwd-reset:'.sha1($request->ip().'|'.$username);
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->with('status', $fallback);
        }
        RateLimiter::hit($throttleKey, 60);

        $user = User::query()
            ->where('username', $username)
            ->where('is_active', true)
            ->first();

        $email = $user !== null ? trim((string) $user->email) : '';
        if ($user === null || $email === '') {
            return back()->with('status', $fallback);
        }

        $resets->sendLink($user);
        $enmascarado = self::enmascararEmail($email);

        return back()->with(
            'status',
            'Enviamos el enlace a '.$enmascarado.'. Revise su bandeja de entrada y la carpeta de spam.',
        );
    }

    /** Ej.: tecnologia@colbeef.com → te*******a@colbeef.com */
    public static function enmascararEmail(string $email): string
    {
        $email = trim($email);
        if ($email === '' || ! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $localLen = mb_strlen($local);

        if ($localLen <= 2) {
            $localMasked = str_repeat('*', max(1, $localLen));
        } elseif ($localLen <= 4) {
            $localMasked = mb_substr($local, 0, 1).str_repeat('*', $localLen - 1);
        } else {
            $localMasked = mb_substr($local, 0, 2)
                .str_repeat('*', $localLen - 3)
                .mb_substr($local, -1);
        }

        return $localMasked.'@'.$domain;
    }
}

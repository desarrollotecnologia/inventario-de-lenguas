<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\PasswordResetByUsername;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.reset-password', [
            'token' => (string) $request->route('token'),
            'username' => Str::lower(trim((string) $request->string('username'))),
        ]);
    }

    public function store(Request $request, PasswordResetByUsername $resets): RedirectResponse
    {
        $validated = $request->validate(
            [
                'token' => ['required', 'string'],
                'username' => ['required', 'string', 'max:191'],
                'password' => ['required', 'confirmed', PasswordRule::defaults()],
            ],
            [
                'username.required' => 'Falta el nombre de usuario del enlace.',
                'password.required' => 'Indique la nueva contraseña.',
                'password.confirmed' => 'La confirmación de la contraseña no coincide.',
            ],
        );

        $status = $resets->reset(
            $validated['username'],
            $validated['token'],
            $validated['password'],
        );

        if ($status === PasswordResetByUsername::STATUS_OK) {
            return redirect()
                ->route('login')
                ->with('status', 'Contraseña actualizada. Ya puede iniciar sesión.');
        }

        $mensajes = [
            PasswordResetByUsername::STATUS_INVALID => 'El enlace no es válido. Solicite uno nuevo.',
            PasswordResetByUsername::STATUS_EXPIRED => 'El enlace ya venció. Solicite uno nuevo.',
            PasswordResetByUsername::STATUS_INACTIVE => 'Su cuenta está inactiva. Contacte al administrador.',
        ];

        throw ValidationException::withMessages([
            'username' => [$mensajes[$status] ?? 'No se pudo restablecer la contraseña. Intente de nuevo.'],
        ]);
    }
}

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <title>Restablecer contraseña — {{ config('app.name') }}</title>
        @include('auth.partials.guest-card-styles')
    </head>
    <body>
        @include('partials.logo-institucional')
        <div class="card">
            <h1>Restablecer contraseña</h1>
            <p class="hint">
                Indique su <strong>nombre de usuario</strong>.
                Enviaremos el enlace al correo registrado en esa cuenta
                (así no se mezclan personas que comparten el mismo correo).
            </p>

            @if (session('status'))
                <p class="flash-ok" role="status">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('password.email') }}" novalidate>
                @csrf
                <div class="field">
                    <label for="username">Usuario</label>
                    <input
                        id="username"
                        type="text"
                        name="username"
                        value="{{ old('username') }}"
                        required
                        autocomplete="username"
                        autofocus
                        spellcheck="false"
                        autocapitalize="none"
                        placeholder="ej. juan.carreno"
                    >
                    @error('username')
                        <p class="error" role="alert">{{ $message }}</p>
                    @enderror
                </div>
                <button type="submit">Enviar enlace</button>
            </form>

            <a class="back" href="{{ route('login') }}">Volver al inicio de sesión</a>
        </div>
    </body>
</html>

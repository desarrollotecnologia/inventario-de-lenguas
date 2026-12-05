<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <title>Nueva contraseña — {{ config('app.name') }}</title>
        @include('auth.partials.guest-card-styles')
    </head>
    <body>
        @include('partials.logo-institucional')
        <div class="card">
            <h1>Nueva contraseña</h1>
            <p class="hint">
                Defina una contraseña segura
                @if ($username !== '')
                    para el usuario <strong>{{ $username }}</strong>
                @endif.
            </p>

            <form method="POST" action="{{ route('password.update') }}" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="username" value="{{ $username }}">

                <div class="field">
                    <label for="username_display">Usuario</label>
                    <input
                        id="username_display"
                        type="text"
                        value="{{ $username }}"
                        disabled
                        autocomplete="username"
                    >
                    @error('username')
                        <p class="error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password">Nueva contraseña</label>
                    <div class="password-wrap">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            required
                            autocomplete="new-password"
                            autofocus
                        >
                        <button
                            type="button"
                            class="toggle-password"
                            data-toggle-password="password"
                            aria-controls="password"
                            aria-pressed="false"
                            aria-label="Mostrar contraseña"
                        >Ver</button>
                    </div>
                    @error('password')
                        <p class="error" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirmar contraseña</label>
                    <div class="password-wrap">
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            required
                            autocomplete="new-password"
                        >
                        <button
                            type="button"
                            class="toggle-password"
                            data-toggle-password="password_confirmation"
                            aria-controls="password_confirmation"
                            aria-pressed="false"
                            aria-label="Mostrar confirmación"
                        >Ver</button>
                    </div>
                </div>

                <button type="submit">Guardar contraseña</button>
            </form>

            <a class="back" href="{{ route('login') }}">Volver al inicio de sesión</a>
        </div>

        <script>
            (function () {
                document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var id = btn.getAttribute('data-toggle-password');
                        var input = id ? document.getElementById(id) : null;
                        if (!input) return;
                        var show = input.type === 'password';
                        input.type = show ? 'text' : 'password';
                        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                        btn.textContent = show ? 'Ocultar' : 'Ver';
                    });
                });
            })();
        </script>
    </body>
</html>

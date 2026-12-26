<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Editar usuario — {{ config('app.name') }}</title>
        @include('gestion-usuarios.partials.head-assets')
    </head>
    <body>
        @include('partials.logo-institucional')
        <header class="page-bar">
            <div>
                <h1>Editar usuario</h1>
                <p class="sub">
                    Actualice los datos de <strong>{{ $usuario->name }}</strong>
                    ({{ $usuario->username }}). Desde aquí también puede restablecer la contraseña.
                </p>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center">
                <a class="link-menu" href="{{ route('gestion.usuarios.index') }}">← Lista de usuarios</a>
                <a class="link-menu" href="{{ route('menu') }}">← Menú</a>
            </div>
        </header>

        <section class="sheet" aria-labelledby="form-editar">
            <h2 id="form-editar" class="section-title" style="margin-bottom: 0.65rem">Datos de la cuenta</h2>

            @if (session('status'))
                <p class="alert alert--ok" role="status">{{ session('status') }}</p>
            @endif
            @if (session('gestion_error'))
                <p class="alert alert--err" role="alert">{{ session('gestion_error') }}</p>
            @endif
            @if ($errors->any())
                <p class="alert alert--err" role="alert">Revise los datos del formulario.</p>
            @endif

            @php
                $extraIdsOld = old('modulos_extra', $modulosExtraIds ?? []);
                $extraIdsOld = is_array($extraIdsOld) ? array_map('intval', $extraIdsOld) : [];
                $idsRolActual = collect($modulosDelRol ?? [])->pluck('id')->map(fn ($id) => (int) $id)->all();
            @endphp
            <form
                class="form-panel form-panel--wide"
                method="post"
                action="{{ route('gestion.usuarios.update', $usuario) }}"
                novalidate
                data-modulos-form
            >
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="field field--full">
                        <label for="gu-name">Nombre completo</label>
                        <input id="gu-name" type="text" name="name" value="{{ old('name', $usuario->name) }}" maxlength="255" required autocomplete="name" />
                        @error('name')
                            <p class="err">{{ $message }}</p>
                        @enderror
                    </div>
                    @php
                        $editUsernameMode = old('username_mode', 'manual');
                        if (! in_array($editUsernameMode, ['auto', 'email', 'manual'], true)) {
                            $editUsernameMode = 'manual';
                        }
                    @endphp
                    <div class="field field--full">
                        <label for="gu-username">Nombre de usuario (login)</label>
                        <input
                            id="gu-username"
                            type="text"
                            name="username"
                            value="{{ old('username', $usuario->username) }}"
                            maxlength="191"
                            required
                            autocomplete="username"
                            spellcheck="false"
                            autocapitalize="none"
                            placeholder="Usuario (ej. juan.carreno) o correo electrónico…"
                        />
                        <input type="hidden" id="gu-username-mode" name="username_mode" value="{{ $editUsernameMode }}" />
                        <div class="username-tools" role="group" aria-label="Opciones rápidas de nombre de usuario">
                            <button type="button" class="username-chip {{ $editUsernameMode === 'auto' ? 'is-on' : '' }}" id="gu-mode-auto" aria-pressed="{{ $editUsernameMode === 'auto' ? 'true' : 'false' }}">
                                Generar del nombre
                            </button>
                            <button type="button" class="username-chip {{ $editUsernameMode === 'email' ? 'is-on' : '' }}" id="gu-mode-email" aria-pressed="{{ $editUsernameMode === 'email' ? 'true' : 'false' }}">
                                Usar el correo
                            </button>
                        </div>
                        <p class="field-hint">Acepta usuario normal (ej. <code>juan.carreno</code>) o un correo electrónico válido.</p>
                        @error('username')
                            <p class="err">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="field field--full">
                        <label for="gu-email">Correo electrónico</label>
                        <input id="gu-email" type="email" name="email" value="{{ old('email', $usuario->email) }}" maxlength="255" required autocomplete="email" />
                        @error('email')
                            <p class="err">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="field field--full">
                        <label for="gu-role">Rol en el sistema</label>
                        <select id="gu-role" name="role" required data-role-select>
                            @foreach ($rolesAsignables as $valor => $etiqueta)
                                <option value="{{ $valor }}" @selected(old('role', $usuario->role) === $valor)>{{ $etiqueta }}</option>
                            @endforeach
                            @if (! array_key_exists($usuario->role, $rolesAsignables))
                                <option value="{{ $usuario->role }}" @selected(old('role', $usuario->role) === $usuario->role)>
                                    {{ $usuario->role }} (legado)
                                </option>
                            @endif
                        </select>
                        @error('role')
                            <p class="err">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field field--full" data-rol-modulos>
                        <label>Módulos del rol</label>
                        <p class="muted" style="margin: 0 0 0.45rem">
                            Vienen de la matriz del rol. No se pueden quitar aquí; cambie el rol o la matriz global.
                        </p>
                        <ul class="mod-chips" data-rol-chips>
                            @forelse ($modulosDelRol ?? [] as $mod)
                                <li data-modulo-id="{{ $mod->id }}">{{ $mod->nombre }}</li>
                            @empty
                                <li class="mod-chips--empty" data-empty-rol>Sin módulos en la matriz de este rol.</li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="field field--full" data-extra-modulos>
                        <label>Módulos adicionales</label>
                        <p class="muted" style="margin: 0 0 0.45rem">
                            Excepciones para esta persona. Marque para habilitar; desmarque para quitar el extra.
                            No incluye Gestión de usuarios ni Observatorio.
                        </p>
                        @error('modulos_extra')
                            <p class="err">{{ $message }}</p>
                        @enderror
                        @error('modulos_extra.*')
                            <p class="err">{{ $message }}</p>
                        @enderror
                        <ul class="mod-extra-list" data-extra-list>
                            @forelse ($modulosOperativos ?? [] as $mod)
                                @php $enRol = in_array((int) $mod->id, $idsRolActual, true); @endphp
                                <li data-extra-row data-modulo-id="{{ $mod->id }}" @if ($enRol) hidden @endif>
                                    <label class="mod-extra-item">
                                        <input
                                            type="checkbox"
                                            name="modulos_extra[]"
                                            value="{{ $mod->id }}"
                                            @checked(in_array((int) $mod->id, $extraIdsOld, true) && ! $enRol)
                                            @disabled($enRol)
                                        />
                                        <span class="mod-extra-item__body">
                                            <span class="mod-extra-item__name">{{ $mod->nombre }}</span>
                                            @if ($mod->descripcion)
                                                <span class="mod-extra-item__hint">{{ $mod->descripcion }}</span>
                                            @endif
                                        </span>
                                    </label>
                                </li>
                            @empty
                                <li class="mod-chips--empty">No hay módulos operativos disponibles.</li>
                            @endforelse
                        </ul>
                        <p class="muted" data-extra-empty hidden style="margin: 0.5rem 0 0">
                            Este rol ya incluye todos los módulos operativos; no hay extras que asignar.
                        </p>
                    </div>
                </div>
                <div class="actions">
                    <button class="btn-submit" type="submit">Guardar cambios</button>
                    <a class="link-menu" href="{{ route('gestion.usuarios.index') }}" style="margin-left: 0.25rem">Cancelar</a>
                </div>
            </form>
        </section>

        <script type="application/json" id="gu-matriz-modulos">@json($matrizModulosPorRol ?? [])</script>
        <script type="application/json" id="gu-modulos-nombres">@json(
            collect($modulosOperativos ?? [])
                ->merge($modulosDelRol ?? [])
                ->unique('id')
                ->mapWithKeys(fn ($m) => [(string) $m->id => $m->nombre])
        )</script>
        <script>
            (function () {
                var form = document.querySelector('[data-modulos-form]');
                if (!form) return;
                var roleSelect = form.querySelector('[data-role-select]');
                var chips = form.querySelector('[data-rol-chips]');
                var extraList = form.querySelector('[data-extra-list]');
                var extraEmpty = form.querySelector('[data-extra-empty]');
                var matrizEl = document.getElementById('gu-matriz-modulos');
                var nombresEl = document.getElementById('gu-modulos-nombres');
                var matriz = {};
                var nombres = {};
                try { matriz = JSON.parse(matrizEl ? matrizEl.textContent : '{}') || {}; } catch (e) {}
                try { nombres = JSON.parse(nombresEl ? nombresEl.textContent : '{}') || {}; } catch (e) {}

                function idsDelRol(role) {
                    var ids = matriz[role] || [];
                    return ids.map(function (id) { return Number(id); });
                }

                function syncUi() {
                    var role = roleSelect ? roleSelect.value : '';
                    var idsRol = idsDelRol(role);
                    var setRol = {};
                    idsRol.forEach(function (id) { setRol[id] = true; });

                    if (chips) {
                        chips.innerHTML = '';
                        if (!idsRol.length) {
                            var empty = document.createElement('li');
                            empty.className = 'mod-chips--empty';
                            empty.textContent = 'Sin módulos en la matriz de este rol.';
                            chips.appendChild(empty);
                        } else {
                            idsRol.forEach(function (id) {
                                var li = document.createElement('li');
                                li.setAttribute('data-modulo-id', String(id));
                                li.textContent = nombres[String(id)] || ('Módulo #' + id);
                                chips.appendChild(li);
                            });
                        }
                    }

                    var visibles = 0;
                    if (extraList) {
                        extraList.querySelectorAll('[data-extra-row]').forEach(function (row) {
                            var id = Number(row.getAttribute('data-modulo-id'));
                            var input = row.querySelector('input[type="checkbox"]');
                            var enRol = !!setRol[id];
                            row.hidden = enRol;
                            if (input) {
                                input.disabled = enRol;
                                if (enRol) {
                                    input.checked = false;
                                }
                            }
                            if (!enRol) visibles += 1;
                        });
                    }
                    if (extraEmpty) {
                        extraEmpty.hidden = visibles > 0;
                    }
                }

                if (roleSelect) {
                    roleSelect.addEventListener('change', syncUi);
                }
                syncUi();

                var nameEl = document.getElementById('gu-name');
                var userEl = document.getElementById('gu-username');
                var emailEl = document.getElementById('gu-email');
                var modeEl = document.getElementById('gu-username-mode');
                var btnAuto = document.getElementById('gu-mode-auto');
                var btnEmail = document.getElementById('gu-mode-email');
                if (nameEl && userEl) {
                    var mode = modeEl ? String(modeEl.value || 'manual') : 'manual';

                    function slugUsername(raw) {
                        var map = {
                            á: 'a', à: 'a', ä: 'a', â: 'a', ã: 'a',
                            é: 'e', è: 'e', ë: 'e', ê: 'e',
                            í: 'i', ì: 'i', ï: 'i', î: 'i',
                            ó: 'o', ò: 'o', ö: 'o', ô: 'o', õ: 'o',
                            ú: 'u', ù: 'u', ü: 'u', û: 'u',
                            ñ: 'n', ç: 'c',
                        };
                        var s = String(raw || '').toLowerCase();
                        s = s.replace(/[áàäâãéèëêíìïîóòöôõúùüûñç]/g, function (c) {
                            return map[c] || c;
                        });
                        s = s.replace(/[^a-z0-9]+/g, '.').replace(/^\.+|\.+$/g, '').replace(/\.{2,}/g, '.');
                        return s.slice(0, 180);
                    }

                    function emailUsername(raw) {
                        return String(raw || '').trim().toLowerCase().slice(0, 191);
                    }

                    function setMode(next) {
                        mode = next;
                        if (modeEl) modeEl.value = mode;
                        if (btnAuto) {
                            btnAuto.classList.toggle('is-on', mode === 'auto');
                            btnAuto.setAttribute('aria-pressed', mode === 'auto' ? 'true' : 'false');
                        }
                        if (btnEmail) {
                            btnEmail.classList.toggle('is-on', mode === 'email');
                            btnEmail.setAttribute('aria-pressed', mode === 'email' ? 'true' : 'false');
                        }
                    }

                    nameEl.addEventListener('input', function () {
                        if (mode !== 'auto') return;
                        userEl.value = slugUsername(nameEl.value);
                    });

                    if (emailEl) {
                        emailEl.addEventListener('input', function () {
                            if (mode !== 'email') return;
                            userEl.value = emailUsername(emailEl.value);
                        });
                    }

                    userEl.addEventListener('input', function () {
                        setMode('manual');
                    });

                    if (btnAuto) {
                        btnAuto.addEventListener('click', function () {
                            setMode('auto');
                            userEl.value = slugUsername(nameEl.value);
                        });
                    }

                    if (btnEmail) {
                        btnEmail.addEventListener('click', function () {
                            setMode('email');
                            if (emailEl) {
                                var mail = emailUsername(emailEl.value);
                                userEl.value = mail;
                                if (!mail) {
                                    emailEl.focus();
                                }
                            }
                        });
                    }

                    setMode(mode);
                }
            })();
        </script>

        <section class="sheet" style="margin-top: 1rem" aria-labelledby="reset-pwd">
            <h2 id="reset-pwd" class="section-title" style="margin-bottom: 0.65rem">Restablecer contraseña</h2>
            <p class="muted" style="margin-top: 0">
                La contraseña temporal será el <strong>nombre de usuario</strong>
                (<code>{{ $usuario->username }}</code>). En el próximo ingreso el sistema pedirá una contraseña nueva y segura.
            </p>
            @if ($usuario->must_change_password)
                <p class="alert alert--ok" role="status" style="margin-top: 0.75rem">
                    Ya está marcado para cambio obligatorio en el próximo acceso.
                </p>
            @endif
            <form
                method="post"
                action="{{ route('gestion.usuarios.reset_password', $usuario) }}"
                style="margin-top: 0.85rem"
                onsubmit="return confirm('¿Restablecer la contraseña de {{ $usuario->username }}? Quedará igual al nombre de usuario hasta que la cambie.');"
            >
                @csrf
                <button class="btn-inline" type="submit">Restablecer contraseña</button>
            </form>
        </section>
    </body>
</html>

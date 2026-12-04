<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Ingreso de Devoluciones — {{ config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />
        <style>
            :root {
                --brand-rose: #f9dff8;
                --brand-green: #7ce8ad;
                --brand-amber: #f0c674;
                --welcome-base: #050807;
                --welcome-surface: rgba(6, 18, 14, 0.78);
                --text: #f4fffa;
            }
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                font-family: "Instrument Sans", ui-sans-serif, system-ui, sans-serif;
                background-color: var(--welcome-base);
                background-image:
                    radial-gradient(ellipse 130% 100% at 0% -15%, rgba(124, 232, 173, 0.22), transparent 52%),
                    radial-gradient(ellipse 110% 90% at 100% 15%, rgba(249, 223, 248, 0.18), transparent 48%);
                color: var(--text);
                padding: 1rem 1.25rem 2rem;
            }
            .page-bar {
                max-width: 40rem;
                margin: 0 auto 1rem;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
            }
            .page-bar h1 { margin: 0; font-size: 1.15rem; font-weight: 700; }
            .page-bar .sub {
                margin: 0.35rem 0 0;
                font-size: 0.82rem;
                line-height: 1.45;
                opacity: 0.88;
                max-width: 28rem;
            }
            .page-bar__actions { display: flex; flex-wrap: wrap; gap: 0.5rem; }
            .link-menu {
                font-size: 0.875rem;
                font-weight: 600;
                color: var(--brand-rose);
                text-decoration: none;
                padding: 0.4rem 0.85rem;
                border-radius: 9999px;
                border: 1px solid color-mix(in srgb, var(--brand-rose) 45%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 8%, transparent);
            }
            .sheet {
                max-width: 40rem;
                margin: 0 auto;
                background: var(--welcome-surface);
                padding: 1.25rem 1.35rem 1.5rem;
                border-radius: 1.25rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 35%, transparent);
            }
            .alert {
                margin: 0 0 1rem;
                padding: 0.65rem 0.85rem;
                border-radius: 8px;
                font-size: 0.85rem;
                font-weight: 600;
            }
            .alert--ok {
                border: 1px solid color-mix(in srgb, var(--brand-green) 50%, transparent);
                background: color-mix(in srgb, var(--brand-green) 12%, transparent);
            }
            .alert--err {
                border: 1px solid color-mix(in srgb, #ff6b6b 55%, transparent);
                background: color-mix(in srgb, #ff6b6b 12%, transparent);
                color: #ffe0e0;
            }
            .field {
                margin: 0 0 0.85rem;
            }
            .field label {
                display: block;
                font-size: 0.68rem;
                font-weight: 800;
                letter-spacing: 0.05em;
                text-transform: uppercase;
                margin-bottom: 0.3rem;
                opacity: 0.85;
            }
            .field input,
            .field textarea {
                width: 100%;
                padding: 0.5rem 0.65rem;
                border-radius: 6px;
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, rgba(0, 0, 0, 0.55));
                background: rgba(4, 14, 11, 0.92);
                color: var(--text);
                font: inherit;
            }
            .field textarea {
                min-height: 4.5rem;
                resize: vertical;
            }
            .combo {
                position: relative;
            }
            .suggest {
                position: absolute;
                left: 0;
                right: 0;
                top: calc(100% + 0.2rem);
                z-index: 40;
                max-height: 14rem;
                overflow: auto;
                margin: 0;
                padding: 0.25rem 0;
                list-style: none;
                border-radius: 8px;
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
                background: rgba(4, 14, 11, 0.97);
                box-shadow: 0 12px 28px rgba(0, 0, 0, 0.45);
            }
            .suggest[hidden] { display: none !important; }
            .suggest li {
                display: flex;
                flex-direction: column;
                gap: 0.1rem;
                padding: 0.45rem 0.7rem;
                cursor: pointer;
                font-size: 0.88rem;
            }
            .suggest li:hover,
            .suggest li.is-active {
                background: color-mix(in srgb, var(--brand-green) 16%, transparent);
            }
            .suggest li .hint {
                font-size: 0.72rem;
                opacity: 0.7;
            }
            .suggest__empty {
                padding: 0.55rem 0.7rem;
                font-size: 0.8rem;
                opacity: 0.75;
                cursor: default;
            }
            .codigo-row {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            .codigo-row input { flex: 1 1 14rem; }
            .btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0.45rem 0.95rem;
                border-radius: 6px;
                font-size: 0.78rem;
                font-weight: 700;
                letter-spacing: 0.03em;
                text-transform: uppercase;
                font-family: inherit;
                cursor: pointer;
                border: 1px solid transparent;
            }
            .btn-primary {
                color: #04261c;
                border-color: color-mix(in srgb, var(--brand-green) 50%, #fff);
                background: linear-gradient(145deg, var(--brand-green), color-mix(in srgb, var(--brand-green) 72%, #1a5c40));
            }
            .btn-ghost {
                border-color: color-mix(in srgb, var(--text) 28%, transparent);
                background: rgba(255, 255, 255, 0.06);
                color: var(--text);
            }
            .btn-primary:disabled {
                opacity: 0.45;
                cursor: not-allowed;
            }
            .preview {
                margin: 0 0 0.75rem;
                padding: 0.55rem 0.7rem;
                border-radius: 8px;
                border: 1px solid color-mix(in srgb, var(--brand-amber) 35%, transparent);
                background: rgba(0, 0, 0, 0.25);
                font-size: 0.82rem;
            }
            .preview[hidden] { display: none !important; }
            .preview.is-vencido {
                border-color: color-mix(in srgb, #ff6b6b 55%, transparent);
                background: color-mix(in srgb, #ff6b6b 12%, transparent);
            }
            .codigos-pendientes {
                list-style: none;
                margin: 0 0 0.85rem;
                padding: 0;
            }
            .codigos-pendientes li {
                display: flex;
                justify-content: space-between;
                gap: 0.75rem;
                align-items: center;
                padding: 0.4rem 0.5rem;
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 16%, transparent);
                font-size: 0.86rem;
            }
            .codigos-pendientes button {
                border: 0;
                background: transparent;
                color: var(--brand-rose);
                cursor: pointer;
                font: inherit;
                font-weight: 700;
                font-size: 0.75rem;
            }
            .section-title {
                margin: 1rem 0 0.65rem;
                font-size: 0.9rem;
                font-weight: 750;
            }
        </style>
    </head>
    <body>
        @include('partials.logo-institucional')
        <header class="page-bar">
            <div>
                <h1>Ingreso de Devoluciones</h1>
                <p class="sub">
                    Escriba en operador, placa o conductor para filtrar y elegir de la lista.
                    Indique el motivo, agregue los códigos y confirme.
                </p>
            </div>
            <div class="page-bar__actions">
                @include('partials.link-volver')
                <a class="link-menu" href="/inventario-de-lenguas">← Inventario</a>
                <a class="link-menu" href="{{ route('menu') }}">← Menú</a>
            </div>
        </header>

        <section class="sheet">
            @if (session('devoluciones_ok'))
                <p class="alert alert--ok" role="status">{{ session('devoluciones_ok') }}</p>
            @endif
            @if (session('devoluciones_error'))
                <p class="alert alert--err" role="alert">{{ session('devoluciones_error') }}</p>
            @endif
            @if ($errors->any())
                <p class="alert alert--err" role="alert">{{ $errors->first() }}</p>
            @endif

            <form id="form-devoluciones" method="post" action="{{ route('inventario.devoluciones.store') }}" autocomplete="off">
                @csrf
                <div id="codigos-hidden"></div>

                <div class="field">
                    <label for="operador">Operador logístico</label>
                    <div class="combo">
                        <input
                            id="operador"
                            name="operador"
                            type="text"
                            value="{{ $operador }}"
                            autocomplete="off"
                            aria-autocomplete="list"
                            aria-controls="suggest-operador"
                            placeholder="Escriba para filtrar…"
                        />
                        <ul class="suggest" id="suggest-operador" role="listbox" hidden></ul>
                    </div>
                </div>
                <div class="field">
                    <label for="placa">Vehículo (placa)</label>
                    <div class="combo">
                        <input
                            id="placa"
                            name="placa"
                            type="text"
                            value="{{ $placa }}"
                            autocomplete="off"
                            aria-autocomplete="list"
                            aria-controls="suggest-placa"
                            placeholder="Escriba para filtrar…"
                        />
                        <ul class="suggest" id="suggest-placa" role="listbox" hidden></ul>
                    </div>
                </div>
                <div class="field">
                    <label for="conductor">Conductor</label>
                    <div class="combo">
                        <input
                            id="conductor"
                            name="conductor"
                            type="text"
                            value="{{ $conductor }}"
                            autocomplete="off"
                            aria-autocomplete="list"
                            aria-controls="suggest-conductor"
                            placeholder="Escriba para filtrar en SIRT…"
                        />
                        <ul class="suggest" id="suggest-conductor" role="listbox" hidden></ul>
                    </div>
                </div>
                <div class="field">
                    <label for="motivo">Motivo de la devolución</label>
                    <textarea
                        id="motivo"
                        name="motivo"
                        maxlength="500"
                        required
                        placeholder="Indique por qué se devuelve…"
                    >{{ $motivo }}</textarea>
                </div>

                <h2 class="section-title">Códigos a ingresar</h2>
                <div class="field">
                    <label for="codigo-input">Código de lengua</label>
                    <div class="codigo-row">
                        <input
                            id="codigo-input"
                            type="text"
                            inputmode="text"
                            autocomplete="off"
                            placeholder="Ej. 2611-11285 — Enter para añadir"
                        />
                        <button type="button" class="btn btn-ghost" id="btn-add-codigo">Añadir</button>
                    </div>
                </div>
                <div class="preview" id="codigo-preview" hidden></div>
                <ul class="codigos-pendientes" id="lista-codigos"></ul>

                <button type="submit" class="btn btn-primary" id="btn-guardar" disabled>
                    Ingresar al inventario
                </button>
            </form>
        </section>

        <script>
            window.devolucionesOperadorPlacaFilas = @json($operadorPlacaFilas ?? []);
            window.devolucionesLookupUrl = @json(route('inventario.devoluciones.lookup', [], false));
        </script>
        <script>
            (function () {
                var input = document.getElementById('codigo-input');
                var btnAdd = document.getElementById('btn-add-codigo');
                var preview = document.getElementById('codigo-preview');
                var lista = document.getElementById('lista-codigos');
                var hiddenBox = document.getElementById('codigos-hidden');
                var btnGuardar = document.getElementById('btn-guardar');
                var form = document.getElementById('form-devoluciones');
                var codigos = {};
                var previewUrl = @json(route('inventario.devoluciones.preview'));
                var filas = Array.isArray(window.devolucionesOperadorPlacaFilas)
                    ? window.devolucionesOperadorPlacaFilas
                    : [];
                var lookupUrl = window.devolucionesLookupUrl || '';

                function syncHidden() {
                    hiddenBox.innerHTML = '';
                    Object.keys(codigos).forEach(function (c) {
                        var inp = document.createElement('input');
                        inp.type = 'hidden';
                        inp.name = 'codigos[]';
                        inp.value = c;
                        hiddenBox.appendChild(inp);
                    });
                    btnGuardar.disabled = Object.keys(codigos).length === 0;
                    renderLista();
                }

                function renderLista() {
                    lista.innerHTML = '';
                    Object.keys(codigos).forEach(function (c) {
                        var meta = codigos[c] || {};
                        var li = document.createElement('li');
                        var left = document.createElement('span');
                        left.textContent = c;
                        if (meta.vida_util) {
                            left.textContent += ' · ' + meta.vida_util;
                        }
                        if (meta.vencido) {
                            left.textContent += ' (vencido)';
                        }
                        var rm = document.createElement('button');
                        rm.type = 'button';
                        rm.textContent = 'Quitar';
                        rm.addEventListener('click', function () {
                            delete codigos[c];
                            syncHidden();
                        });
                        li.appendChild(left);
                        li.appendChild(rm);
                        lista.appendChild(li);
                    });
                }

                function showPreview(data) {
                    preview.hidden = false;
                    preview.classList.toggle('is-vencido', !!data.vencido);
                    var parts = [];
                    parts.push('<strong>' + (data.codigo || '') + '</strong>');
                    if (data.vida_util) {
                        parts.push('Vida útil: ' + data.vida_util);
                    }
                    if (data.fecha_vencimiento) {
                        parts.push('Vence: ' + data.fecha_vencimiento);
                    }
                    if (data.vencido) {
                        parts.push('<strong>Ya está vencido</strong>');
                    } else if (data.por_vencer) {
                        parts.push('Por vencer (hoy/mañana)');
                    }
                    preview.innerHTML = parts.join(' · ');
                }

                function addCodigo(raw) {
                    var codigo = String(raw || '').trim();
                    if (!codigo) {
                        return;
                    }
                    fetch(previewUrl + '?_=1&codigo=' + encodeURIComponent(codigo), {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    })
                        .then(function (r) {
                            return r.json();
                        })
                        .then(function (data) {
                            if (!data.ok) {
                                preview.hidden = false;
                                preview.classList.add('is-vencido');
                                preview.textContent = data.message || 'No se pudo validar el código.';
                                return;
                            }
                            showPreview(data);
                            codigos[data.codigo] = data;
                            syncHidden();
                            input.value = '';
                            input.focus();
                        })
                        .catch(function () {
                            preview.hidden = false;
                            preview.classList.add('is-vencido');
                            preview.textContent = 'Error al validar el código.';
                        });
                }

                btnAdd.addEventListener('click', function () {
                    addCodigo(input.value);
                });
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        addCodigo(input.value);
                    }
                });

                form.addEventListener('submit', function (e) {
                    if (Object.keys(codigos).length === 0) {
                        e.preventDefault();
                        alert('Añada al menos un código.');
                        return;
                    }
                    var vencidos = Object.keys(codigos).filter(function (c) {
                        return codigos[c] && codigos[c].vencido;
                    });
                    if (vencidos.length > 0) {
                        if (
                            !confirm(
                                'Hay ' +
                                    vencidos.length +
                                    ' código(s) vencido(s). ¿Ingresarlos igual como devolución?',
                            )
                        ) {
                            e.preventDefault();
                        }
                    }
                });

                /* —— Autocompletado individual (como despacho) —— */
                function hideAllSuggest() {
                    ['suggest-operador', 'suggest-placa', 'suggest-conductor'].forEach(function (id) {
                        var el = document.getElementById(id);
                        if (el) {
                            el.hidden = true;
                            el.innerHTML = '';
                        }
                    });
                }

                function compact(s) {
                    return String(s || '')
                        .toLowerCase()
                        .replace(/[\s\-]+/g, '');
                }

                function uniqueOperadores(q) {
                    var seen = {};
                    var out = [];
                    var qq = String(q || '').trim().toLowerCase();
                    filas.forEach(function (row) {
                        var op = String(row.operador || '').trim();
                        if (!op) return;
                        var key = op.toLowerCase();
                        if (seen[key]) return;
                        if (qq && key.indexOf(qq) === -1) return;
                        seen[key] = true;
                        out.push({ value: op, hint: null });
                    });
                    out.sort(function (a, b) {
                        return a.value.localeCompare(b.value, 'es', { sensitivity: 'base' });
                    });
                    return out.slice(0, 40);
                }

                var operadorEl = document.getElementById('operador');
                var placaEl = document.getElementById('placa');
                var suggestOperador = document.getElementById('suggest-operador');
                var suggestPlaca = document.getElementById('suggest-placa');

                function operadorActual() {
                    return String(operadorEl.value || '').trim();
                }

                function placaPerteneceAOperador(placa, operador) {
                    var opKey = String(operador || '').trim().toLowerCase();
                    var plKey = compact(placa);
                    if (!opKey || !plKey) return false;
                    return filas.some(function (row) {
                        return (
                            String(row.operador || '').trim().toLowerCase() === opKey &&
                            compact(row.placa) === plKey
                        );
                    });
                }

                function filtrarPlacas(q, operadorFiltro) {
                    var opFiltro = String(
                        operadorFiltro != null ? operadorFiltro : operadorActual(),
                    )
                        .trim()
                        .toLowerCase();
                    var qq = String(q || '').trim().toLowerCase();
                    var qCompact = compact(q);
                    var out = [];
                    var seen = {};
                    filas.forEach(function (row) {
                        var pl = String(row.placa || '').trim();
                        var op = String(row.operador || '').trim();
                        if (!pl) return;
                        if (opFiltro && op.toLowerCase() !== opFiltro) return;
                        if (qq) {
                            var plLow = pl.toLowerCase();
                            if (plLow.indexOf(qq) === -1 && compact(pl).indexOf(qCompact) === -1) {
                                return;
                            }
                        }
                        var key = compact(pl);
                        if (seen[key]) return;
                        seen[key] = true;
                        out.push({
                            value: pl,
                            hint: opFiltro ? null : op || null,
                        });
                    });
                    out.sort(function (a, b) {
                        return a.value.localeCompare(b.value, 'es', { sensitivity: 'base' });
                    });
                    return out.slice(0, 60);
                }

                function renderSuggest(listEl, items, onPick, emptyText) {
                    listEl.innerHTML = '';
                    if (!items.length) {
                        var empty = document.createElement('li');
                        empty.className = 'suggest__empty';
                        empty.textContent =
                            emptyText || 'Sin coincidencias. Puede escribir el valor a mano.';
                        listEl.appendChild(empty);
                        listEl.hidden = false;
                        return;
                    }
                    items.forEach(function (item, idx) {
                        var li = document.createElement('li');
                        li.setAttribute('role', 'option');
                        li.dataset.index = String(idx);
                        var main = document.createElement('span');
                        main.textContent = item.value;
                        li.appendChild(main);
                        if (item.hint) {
                            var hint = document.createElement('span');
                            hint.className = 'hint';
                            hint.textContent = item.hint;
                            li.appendChild(hint);
                        }
                        li.addEventListener('mousedown', function (e) {
                            e.preventDefault();
                            onPick(item);
                        });
                        listEl.appendChild(li);
                    });
                    listEl.hidden = false;
                }

                function showPlacasDelOperador(operador) {
                    var items = filtrarPlacas('', operador);
                    var emptyMsg = operador
                        ? 'No hay vehículos registrados para «' + operador + '». Escriba la placa a mano.'
                        : 'Sin coincidencias. Puede escribir el valor a mano.';
                    renderSuggest(
                        suggestPlaca,
                        items,
                        function (item) {
                            placaEl.value = item.value;
                            suggestPlaca.hidden = true;
                            suggestPlaca.innerHTML = '';
                            placaEl.focus();
                        },
                        emptyMsg,
                    );
                }

                function wireLocalCombo(inputEl, listEl, getItems, onPickExtra) {
                    var active = -1;

                    function refresh() {
                        active = -1;
                        var result = getItems(inputEl.value);
                        var items = Array.isArray(result) ? result : result.items || [];
                        var emptyText = Array.isArray(result) ? null : result.emptyText || null;
                        renderSuggest(
                            listEl,
                            items,
                            function (item) {
                                inputEl.value = item.value;
                                listEl.hidden = true;
                                listEl.innerHTML = '';
                                if (typeof onPickExtra === 'function') {
                                    onPickExtra(item);
                                } else {
                                    inputEl.focus();
                                }
                            },
                            emptyText,
                        );
                    }

                    inputEl.addEventListener('focus', refresh);
                    inputEl.addEventListener('input', refresh);
                    inputEl.addEventListener('keydown', function (e) {
                        var items = listEl.querySelectorAll('li[role="option"]');
                        if (listEl.hidden || !items.length) {
                            if (e.key === 'Escape') hideAllSuggest();
                            return;
                        }
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            active = Math.min(active + 1, items.length - 1);
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            active = Math.max(active - 1, 0);
                        } else if (e.key === 'Enter' && active >= 0) {
                            e.preventDefault();
                            items[active].dispatchEvent(new MouseEvent('mousedown'));
                            return;
                        } else if (e.key === 'Escape') {
                            hideAllSuggest();
                            return;
                        } else {
                            return;
                        }
                        items.forEach(function (li, i) {
                            li.classList.toggle('is-active', i === active);
                        });
                        if (active >= 0 && items[active]) {
                            items[active].scrollIntoView({ block: 'nearest' });
                        }
                    });
                    inputEl.addEventListener('blur', function () {
                        setTimeout(function () {
                            if (document.activeElement !== placaEl) {
                                listEl.hidden = true;
                            }
                        }, 150);
                    });
                }

                wireLocalCombo(
                    operadorEl,
                    suggestOperador,
                    uniqueOperadores,
                    function (item) {
                        // Al elegir operador: limpia placa si no es de esa empresa y muestra sus vehículos.
                        if (
                            placaEl.value.trim() !== '' &&
                            !placaPerteneceAOperador(placaEl.value, item.value)
                        ) {
                            placaEl.value = '';
                        }
                        hideAllSuggest();
                        placaEl.focus();
                        showPlacasDelOperador(item.value);
                    },
                );
                wireLocalCombo(placaEl, suggestPlaca, function (q) {
                    var op = operadorActual();
                    var items = filtrarPlacas(q, op);
                    return {
                        items: items,
                        emptyText: op
                            ? 'Sin vehículos de «' +
                              op +
                              '» con ese filtro. Escriba la placa a mano.'
                            : 'Sin coincidencias. Puede escribir el valor a mano.',
                    };
                });

                (function wireConductor() {
                    var el = document.getElementById('conductor');
                    var listEl = document.getElementById('suggest-conductor');
                    var timer = null;
                    var controller = null;
                    var active = -1;

                    function pick(item) {
                        el.value = item.value;
                        listEl.hidden = true;
                        listEl.innerHTML = '';
                        el.focus();
                    }

                    function run(q) {
                        if (!lookupUrl) {
                            renderSuggest(listEl, [], pick);
                            return;
                        }
                        if (controller) {
                            controller.abort();
                        }
                        controller = new AbortController();
                        var url =
                            lookupUrl +
                            '?_=1&focus=conductor&search=' +
                            encodeURIComponent(String(q || '').trim());
                        listEl.innerHTML = '';
                        var loading = document.createElement('li');
                        loading.className = 'suggest__empty';
                        loading.textContent = 'Buscando…';
                        listEl.appendChild(loading);
                        listEl.hidden = false;

                        fetch(url, {
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'X-Despacho-Lookup-Focus': 'conductor',
                            },
                            credentials: 'same-origin',
                            signal: controller.signal,
                        })
                            .then(function (r) {
                                return r.json();
                            })
                            .then(function (data) {
                                var rows = data && Array.isArray(data.data) ? data.data : [];
                                var items = [];
                                var seen = {};
                                rows.forEach(function (row) {
                                    var nombre = String(row.nombre_conductor || '').trim();
                                    if (!nombre) return;
                                    var key = nombre.toLowerCase();
                                    if (seen[key]) return;
                                    seen[key] = true;
                                    var hintParts = [];
                                    if (row.placa_vehiculo) hintParts.push(String(row.placa_vehiculo));
                                    if (row.empresa) hintParts.push(String(row.empresa));
                                    items.push({
                                        value: nombre,
                                        hint: hintParts.length ? hintParts.join(' · ') : null,
                                    });
                                });
                                active = -1;
                                renderSuggest(listEl, items, pick);
                            })
                            .catch(function (err) {
                                if (err && err.name === 'AbortError') return;
                                listEl.innerHTML = '';
                                var fail = document.createElement('li');
                                fail.className = 'suggest__empty';
                                fail.textContent = 'No se pudo consultar SIRT. Escriba el conductor a mano.';
                                listEl.appendChild(fail);
                                listEl.hidden = false;
                            });
                    }

                    el.addEventListener('focus', function () {
                        clearTimeout(timer);
                        timer = setTimeout(function () {
                            run(el.value);
                        }, 120);
                    });
                    el.addEventListener('input', function () {
                        clearTimeout(timer);
                        timer = setTimeout(function () {
                            run(el.value);
                        }, 220);
                    });
                    el.addEventListener('keydown', function (e) {
                        var items = listEl.querySelectorAll('li[role="option"]');
                        if (listEl.hidden || !items.length) {
                            if (e.key === 'Escape') hideAllSuggest();
                            return;
                        }
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            active = Math.min(active + 1, items.length - 1);
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            active = Math.max(active - 1, 0);
                        } else if (e.key === 'Enter' && active >= 0) {
                            e.preventDefault();
                            items[active].dispatchEvent(new MouseEvent('mousedown'));
                            return;
                        } else if (e.key === 'Escape') {
                            hideAllSuggest();
                            return;
                        } else {
                            return;
                        }
                        items.forEach(function (li, i) {
                            li.classList.toggle('is-active', i === active);
                        });
                        if (active >= 0 && items[active]) {
                            items[active].scrollIntoView({ block: 'nearest' });
                        }
                    });
                    el.addEventListener('blur', function () {
                        setTimeout(function () {
                            listEl.hidden = true;
                        }, 150);
                    });
                })();

                document.addEventListener('click', function (e) {
                    if (!e.target.closest || !e.target.closest('.combo')) {
                        hideAllSuggest();
                    }
                });
            })();
        </script>
    </body>
</html>

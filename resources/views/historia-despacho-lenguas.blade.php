<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Historial de despacho de lenguas — {{ config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />
        <style>
            :root {
                --brand-rose: #f9dff8;
                --brand-green: #7ce8ad;
                --welcome-base: #050807;
                --welcome-surface: rgba(6, 18, 14, 0.78);
                --text: #f4fffa;
            }
            * {
                box-sizing: border-box;
            }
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
                max-width: 90rem;
                margin: 0 auto 1rem;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
            }
            .page-bar h1 {
                margin: 0;
                font-size: 1.15rem;
                font-weight: 700;
            }
            .page-bar .sub {
                margin: 0.35rem 0 0;
                font-size: 0.82rem;
                line-height: 1.45;
                opacity: 0.88;
                max-width: 52rem;
            }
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
                max-width: 90rem;
                margin: 0 auto;
                background: var(--welcome-surface);
                padding: 1.25rem 1.35rem 1.5rem;
                border-radius: 1.25rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 35%, transparent);
            }
            .muted {
                margin: 0 0 1rem;
                font-size: 0.85rem;
                color: color-mix(in srgb, var(--text) 68%, transparent);
            }
            .alert {
                margin: 0 0 1rem;
                padding: 0.85rem 1rem;
                border-radius: 0.65rem;
                font-size: 0.9rem;
                font-weight: 600;
                line-height: 1.45;
            }
            .alert--err {
                border: 1px solid color-mix(in srgb, #ffb4b4 55%, transparent);
                background: color-mix(in srgb, #5c1a1a 55%, rgba(0, 0, 0, 0.35));
                color: #ffe4e4;
            }
            .alert--info {
                border: 1px solid color-mix(in srgb, var(--brand-green) 50%, transparent);
                background: color-mix(in srgb, var(--brand-green) 14%, rgba(0, 0, 0, 0.35));
                color: var(--text);
            }
            .alert--warn {
                border: 1px solid color-mix(in srgb, #f5d78e 55%, transparent);
                background: color-mix(in srgb, #5c4a1a 50%, rgba(0, 0, 0, 0.35));
                color: #fff3d0;
            }
            .alert a {
                color: inherit;
                font-weight: 800;
                text-decoration: underline;
                text-underline-offset: 2px;
            }
            .alert .alert__cta {
                display: inline-block;
                margin-top: 0.55rem;
                padding: 0.4rem 0.85rem;
                border-radius: 9999px;
                border: 1px solid color-mix(in srgb, var(--brand-green) 55%, transparent);
                background: color-mix(in srgb, var(--brand-green) 18%, transparent);
                color: var(--brand-green);
                font-weight: 700;
                font-size: 0.82rem;
                text-decoration: none;
            }
            .alert .alert__cta:hover {
                background: color-mix(in srgb, var(--brand-green) 28%, transparent);
            }
            .filtros-form {
                margin: 0 0 1.15rem;
                padding: 1rem 1rem 1.05rem;
                border-radius: 0.75rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 28%, rgba(0, 0, 0, 0.45));
                background: rgba(0, 0, 0, 0.22);
            }
            .filtros-form__title {
                margin: 0 0 0.65rem;
                font-size: 0.72rem;
                font-weight: 800;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                color: color-mix(in srgb, var(--brand-green) 85%, var(--text));
            }
            .filtros-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(11rem, 1fr));
                gap: 0.65rem 1rem;
                align-items: end;
            }
            .filtros-field label {
                display: block;
                font-size: 0.68rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                margin-bottom: 0.28rem;
                opacity: 0.92;
            }
            .filtros-field input[type='date'],
            .filtros-field input[type='text'],
            .filtros-field select {
                width: 100%;
                padding: 0.42rem 0.45rem;
                font-size: 0.82rem;
                font-family: inherit;
                color: var(--text);
                border-radius: 6px;
                border: 1px solid color-mix(in srgb, var(--brand-green) 35%, rgba(0, 0, 0, 0.55));
                background: rgba(4, 14, 11, 0.92);
            }
            /*
               Chromium a menudo pinta el bitmap nativo ENCIMA del background del pseudo-elemento.
               Ocultamos el indicador nativo y dibujamos un calendario blanco encima del input (::after del wrapper).
            */
            .filtros-field .date-input-shell {
                position: relative;
                display: block;
                width: 100%;
            }
            .filtros-field .date-input-shell input[type='date'] {
                padding-right: 2.35rem;
            }
            .filtros-field .date-input-shell input[type='date']::-webkit-calendar-picker-indicator {
                opacity: 0;
                cursor: pointer;
                width: 2.35rem;
                height: 100%;
                margin: 0;
                padding: 0;
                position: absolute;
                right: 0;
                top: 0;
            }
            .filtros-field .date-input-shell input[type='date']::-moz-calendar-picker-indicator {
                opacity: 0;
                cursor: pointer;
                width: 2.35rem;
                height: 100%;
                margin: 0;
                padding: 0;
            }
            .filtros-field .date-input-shell::after {
                content: '';
                position: absolute;
                right: 0.42rem;
                top: 50%;
                transform: translateY(-50%);
                width: 1.2rem;
                height: 1.2rem;
                z-index: 2;
                pointer-events: none;
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%23ffffff' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='4' width='18' height='18' rx='2' ry='2'/%3E%3Cpath d='M16 2v4M8 2v4M3 10h18'/%3E%3C/svg%3E");
                background-size: contain;
                background-repeat: no-repeat;
                background-position: center;
            }
            .filtros-field select {
                cursor: pointer;
            }
            .filtros-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem 0.65rem;
                align-items: center;
                margin-top: 0.85rem;
            }
            .btn-filtrar {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0.42rem 1rem;
                font-size: 0.78rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: #04261c;
                border: 1px solid color-mix(in srgb, var(--brand-green) 50%, #fff);
                border-radius: 6px;
                cursor: pointer;
                font-family: inherit;
                background: linear-gradient(145deg, var(--brand-green), color-mix(in srgb, var(--brand-green) 72%, #1a5c40));
            }
            .btn-filtrar:hover {
                filter: brightness(1.06);
            }
            .link-limpiar {
                font-size: 0.82rem;
                font-weight: 600;
                color: var(--brand-rose);
                text-decoration: none;
                padding: 0.38rem 0.65rem;
                border-radius: 9999px;
                border: 1px solid color-mix(in srgb, var(--brand-rose) 38%, transparent);
            }
            .link-limpiar:hover {
                text-decoration: underline;
            }
            .table-wrap {
                overflow-x: auto;
                border-radius: 0.65rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 28%, rgba(0, 0, 0, 0.5));
            }
            table.data {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.8rem;
            }
            table.data th,
            table.data td {
                border: 1px solid color-mix(in srgb, var(--brand-green) 28%, rgba(0, 0, 0, 0.5));
                padding: 0.45rem 0.5rem;
                text-align: left;
                vertical-align: top;
            }
            table.data th {
                background: linear-gradient(
                    180deg,
                    color-mix(in srgb, var(--brand-green) 24%, transparent),
                    color-mix(in srgb, var(--brand-green) 10%, transparent)
                );
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                font-size: 0.65rem;
            }
            table.data tbody tr:nth-child(even) {
                background: rgba(0, 0, 0, 0.2);
            }
            table.data th.col-tipo,
            table.data td.col-tipo {
                white-space: nowrap;
                vertical-align: middle;
            }
            .badge-tipo {
                display: inline-block;
                padding: 0.2rem 0.45rem;
                border-radius: 6px;
                font-size: 0.65rem;
                font-weight: 800;
                letter-spacing: 0.04em;
                text-transform: uppercase;
            }
            .badge-tipo--despacho {
                border: 1px solid color-mix(in srgb, var(--brand-green) 55%, transparent);
                background: color-mix(in srgb, var(--brand-green) 18%, transparent);
                color: var(--text);
            }
            .badge-tipo--desposte {
                border: 1px solid color-mix(in srgb, var(--brand-rose) 55%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 14%, transparent);
                color: var(--text);
            }
            table.data th.col-empresa,
            table.data td.col-empresa {
                min-width: 8rem;
                max-width: 18rem;
                white-space: normal;
                word-break: break-word;
                overflow-wrap: anywhere;
            }
            .btn-detalle {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0.35rem 0.75rem;
                font-size: 0.72rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: #04261c;
                border: 1px solid color-mix(in srgb, var(--brand-green) 50%, #fff);
                border-radius: 6px;
                cursor: pointer;
                font-family: inherit;
                background: linear-gradient(145deg, var(--brand-green), color-mix(in srgb, var(--brand-green) 72%, #1a5c40));
            }
            .btn-detalle:hover {
                filter: brightness(1.06);
            }
            .pagination-wrap {
                margin-top: 1rem;
                font-size: 0.85rem;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.65rem 1rem;
            }
            .pagination-wrap a {
                color: var(--brand-rose);
                font-weight: 600;
            }
            .pagination-wrap a:hover {
                text-decoration: underline;
            }
            .pagination-wrap .page-now {
                color: color-mix(in srgb, var(--text) 75%, transparent);
            }
            .hist-backdrop {
                position: fixed;
                inset: 0;
                z-index: 1000;
                display: none;
                align-items: center;
                justify-content: center;
                padding: 1rem;
                background: rgba(0, 0, 0, 0.65);
                backdrop-filter: blur(4px);
            }
            .hist-backdrop.is-open {
                display: flex;
            }
            .hist-dialog {
                position: relative;
                width: 100%;
                max-width: 36rem;
                max-height: min(85vh, 28rem);
                display: flex;
                flex-direction: column;
                border-radius: 1rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
                background: rgba(6, 18, 14, 0.96);
                box-shadow: 0 24px 48px rgba(0, 0, 0, 0.45);
            }
            .hist-dialog__head {
                padding: 0.85rem 1rem;
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 25%, transparent);
            }
            .hist-dialog__head h2 {
                margin: 0;
                font-size: 0.95rem;
                font-weight: 700;
            }
            .hist-dialog__body {
                flex: 1;
                overflow: auto;
                padding: 0.75rem 1rem 1rem;
                font-size: 0.85rem;
                line-height: 1.5;
            }
            .hist-dialog__body .hist-detalle-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.78rem;
            }
            .hist-dialog__body .hist-detalle-table th,
            .hist-dialog__body .hist-detalle-table td {
                border: 1px solid color-mix(in srgb, var(--brand-green) 28%, rgba(0, 0, 0, 0.5));
                padding: 0.35rem 0.45rem;
                text-align: left;
                vertical-align: top;
                white-space: normal;
                word-break: break-word;
                overflow-wrap: anywhere;
            }
            .hist-dialog__body .hist-detalle-table th {
                background: color-mix(in srgb, var(--brand-green) 18%, transparent);
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                font-size: 0.62rem;
            }
            .hist-dialog__body .chip-adicional {
                display: inline-block;
                margin-left: 0.4rem;
                padding: 0.1rem 0.4rem;
                border-radius: 9999px;
                font-size: 0.62rem;
                font-weight: 800;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                background: color-mix(in srgb, var(--brand-rose) 22%, transparent);
                color: #ffe9fc;
                vertical-align: middle;
                white-space: nowrap;
            }
            .hist-dialog__body .chip-prog {
                display: inline-block;
                padding: 0.1rem 0.45rem;
                border-radius: 9999px;
                font-size: 0.7rem;
                font-weight: 800;
                letter-spacing: 0.04em;
                background: color-mix(in srgb, #38bdf8 28%, transparent);
                color: #e0f4ff;
                box-shadow: inset 0 0 0 1px color-mix(in srgb, #7dd3fc 55%, transparent);
                vertical-align: middle;
                white-space: nowrap;
            }
            .hist-dialog__body .hist-detalle-table th.col-programacion,
            .hist-dialog__body .hist-detalle-table td.col-programacion {
                width: 1%;
                white-space: nowrap;
                text-align: center;
                vertical-align: middle;
            }
            .hist-dialog__body .hist-detalle-table th:first-child,
            .hist-dialog__body .hist-detalle-table td:first-child {
                width: 0.01%;
                white-space: nowrap;
                vertical-align: middle;
                word-break: normal;
                overflow-wrap: normal;
            }
            .hist-dialog__body ul {
                margin: 0.5rem 0 0;
                padding-left: 1.15rem;
            }
            .hist-dialog__foot {
                padding: 0.65rem 1rem;
                border-top: 1px solid color-mix(in srgb, var(--brand-green) 25%, transparent);
                display: flex;
                justify-content: flex-end;
            }
            .btn-close-hist {
                padding: 0.45rem 1rem;
                border-radius: 9999px;
                border: 1px solid color-mix(in srgb, var(--brand-rose) 45%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 10%, transparent);
                color: var(--brand-rose);
                font-weight: 600;
                font-size: 0.85rem;
                cursor: pointer;
                font-family: inherit;
            }
            .hist-msg-err {
                color: #ffb4b4;
                font-weight: 600;
            }
            .btn-ir-arriba {
                position: absolute;
                right: 1.5rem;
                bottom: 4.1rem;
                z-index: 5;
                width: 2.55rem;
                height: 2.55rem;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 0;
                border-radius: 9999px;
                cursor: pointer;
                color: #04261c;
                background: linear-gradient(180deg, color-mix(in srgb, var(--brand-green) 92%, #fff), var(--brand-green));
                border: 1px solid color-mix(in srgb, var(--brand-green) 60%, #fff);
                box-shadow: 0 6px 18px rgba(0, 0, 0, 0.45), 0 0 14px color-mix(in srgb, var(--brand-green) 45%, transparent);
                opacity: 0;
                transform: translateY(0.6rem);
                pointer-events: none;
                transition: opacity 0.2s ease, transform 0.2s ease, filter 0.15s ease;
            }
            .btn-ir-arriba.is-visible {
                opacity: 1;
                transform: translateY(0);
                pointer-events: auto;
            }
            .btn-ir-arriba:hover {
                filter: brightness(1.08);
            }
            .btn-ir-arriba:focus-visible {
                outline: 2px solid #fff;
                outline-offset: 2px;
            }
            .btn-ir-arriba svg {
                width: 1.2rem;
                height: 1.2rem;
            }
        </style>
    </head>
    <body>
        @include('partials.logo-institucional')
        <header class="page-bar">
            <div>
                <h1>Historial de despacho de lenguas</h1>
                <p class="sub">
                    Registro unificado de <strong>despachos</strong> y de <strong>movimientos a Planta de Desposte</strong>:
                    fecha, tipo, datos de transporte (si aplica), cantidad de lenguas y usuario. Use
                    <strong>Ver detalle</strong> para ver id de producto, propietario y destino de cada lengua.
                </p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                @include('partials.link-volver')
                <a class="link-menu" href="{{ route('menu') }}">← Menú</a>
            </div>
        </header>

        <section class="sheet">
            <form
                id="hist-filters"
                class="filtros-form"
                method="get"
                action=""
                aria-labelledby="filtros-historial-heading"
            >
                <h2 id="filtros-historial-heading" class="filtros-form__title">Filtros del historial</h2>
                <div class="filtros-grid">
                    <div class="filtros-field">
                        <label for="filtro-codigo">Código / Id producto</label>
                        <input
                            id="filtro-codigo"
                            type="text"
                            name="codigo"
                            value="{{ $filtros['codigo'] ?? '' }}"
                            maxlength="80"
                            autocomplete="off"
                            placeholder="Ej. 2611-06259"
                        />
                    </div>
                    <div class="filtros-field">
                        <label for="filtro-desde">Desde</label>
                        <span class="date-input-shell">
                            <input id="filtro-desde" type="date" name="desde" value="{{ $filtros['desde'] ?? '' }}" autocomplete="off" />
                        </span>
                    </div>
                    <div class="filtros-field">
                        <label for="filtro-hasta">Hasta</label>
                        <span class="date-input-shell">
                            <input id="filtro-hasta" type="date" name="hasta" value="{{ $filtros['hasta'] ?? '' }}" autocomplete="off" />
                        </span>
                    </div>
                    <div class="filtros-field">
                        <label for="filtro-tipo">Tipo de movimiento</label>
                        <select id="filtro-tipo" name="tipo">
                            <option value="" @selected(($filtros['tipo'] ?? '') === '')>Todos</option>
                            <option value="despacho" @selected(($filtros['tipo'] ?? '') === 'despacho')>Despacho</option>
                            <option value="desposte" @selected(($filtros['tipo'] ?? '') === 'desposte')>Planta de Desposte</option>
                        </select>
                    </div>
                    <div class="filtros-field">
                        <label for="filtro-operador">Operador logístico</label>
                        <select id="filtro-operador" name="operador">
                            <option value="" @selected(($filtros['operador'] ?? '') === '')>Todos</option>
                            @foreach ($operadoresLista as $op)
                                <option value="{{ $op }}" @selected(($filtros['operador'] ?? '') === $op)>{{ $op }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="filtros-actions">
                    <button type="submit" class="btn-filtrar">Aplicar filtros</button>
                    @if ($filtrosActivos ?? false)
                        <a class="link-limpiar" href="/historia-despacho-lenguas">Quitar filtros</a>
                    @endif
                </div>
                @if (($filtros['codigo'] ?? '') !== '')
                    <p class="muted" style="margin: 0.65rem 0 0; font-size: 0.78rem">
                        Buscando el movimiento (despacho o desposte) donde aparece el código
                        <strong>{{ $filtros['codigo'] }}</strong>. Use <strong>Ver detalle</strong> para confirmar la lengua en el listado.
                    </p>
                @endif
                @if (($filtros['operador'] ?? '') !== '')
                    <p class="muted" style="margin: 0.65rem 0 0; font-size: 0.78rem">
                        Con operador seleccionado solo se listan <strong>despachos</strong> (los movimientos a Planta de Desposte no tienen operador asignado).
                    </p>
                @endif
            </form>

            @if ($movimientos->isEmpty())
                @php
                    $hintCodigo = $codigoSinHistorialHint ?? null;
                    $codigoMostrar = (string) ($filtros['codigo'] ?? '');
                @endphp
                @if (($filtros['codigo'] ?? '') !== '' && $hintCodigo === 'inexistente')
                    <div class="alert alert--err" role="alert">
                        El código <strong>{{ $codigoMostrar }}</strong> no está en el inventario local.
                        Verifique el código o revise si falta importar desde SIRT.
                    </div>
                @elseif (($filtros['codigo'] ?? '') !== '' && $hintCodigo === 'disponible_en_inventario')
                    <div class="alert alert--info" role="status">
                        El código <strong>{{ $codigoMostrar }}</strong> está disponible en inventario
                        (aún no se ha despachado ni enviado a desposte). Vaya al módulo de
                        <strong>Inventario de Lenguas</strong> para verlo.
                        <div>
                            <a
                                class="alert__cta"
                                href="/inventario-de-lenguas?id_producto={{ urlencode($codigoMostrar) }}"
                            >Abrir en Inventario de Lenguas →</a>
                        </div>
                    </div>
                @elseif (($filtros['codigo'] ?? '') !== '' && $hintCodigo === 'con_otros_filtros')
                    <div class="alert alert--warn" role="status">
                        El código <strong>{{ $codigoMostrar }}</strong> sí tiene movimientos, pero ninguno
                        coincide con los demás filtros. Pruebe ampliar fechas o quitar el filtro de tipo/operador.
                    </div>
                @elseif ($filtrosActivos ?? false)
                    <p class="muted">
                        No hay movimientos que coincidan con los filtros indicados. Pruebe ampliar fechas o cambiar tipo / operador.
                    </p>
                @else
                    <p class="muted">
                        Aún no hay movimientos en el historial. Aparecen al usar <strong>Terminar despacho</strong> en
                        despacho de lenguas o <strong>Registrar movimiento a Planta de Desposte</strong> en Lenguas
                        Desposte.
                    </p>
                @endif
            @else
                <p class="muted">
                    Se muestran <strong>{{ $movimientos->total() }}</strong> movimiento(s){{ ($filtrosActivos ?? false) ? ' con los filtros aplicados' : ' en total' }}
                    @if (($filtros['codigo'] ?? '') !== '')
                        · código <strong>{{ $filtros['codigo'] }}</strong>
                    @endif
                    . Página {{ $movimientos->currentPage() }} de {{ $movimientos->lastPage() }}.
                </p>
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th class="col-tipo">Tipo</th>
                                <th class="col-empresa">Operador logístico</th>
                                <th>Conductor</th>
                                <th>Placa</th>
                                <th>Lenguas</th>
                                <th>Usuario</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($movimientos as $m)
                                <tr>
                                    <td>{{ \App\Support\FechaHoraLocalUi::fechaHora($m->realizado_at, 'd/m/Y H:i') }}</td>
                                    <td class="col-tipo">
                                        @if ($m->movimiento_tipo === 'desposte')
                                            <span class="badge-tipo badge-tipo--desposte">Desposte</span>
                                        @else
                                            <span class="badge-tipo badge-tipo--despacho">Despacho</span>
                                        @endif
                                    </td>
                                    <td class="col-empresa">{{ $m->empresa !== null && $m->empresa !== '' ? $m->empresa : '—' }}</td>
                                    <td>{{ $m->conductor !== null && $m->conductor !== '' ? $m->conductor : '—' }}</td>
                                    <td>{{ $m->placa !== null && $m->placa !== '' ? $m->placa : '—' }}</td>
                                    <td>{{ (int) ($m->lenguas_count ?? 0) }}</td>
                                    <td>{{ $m->user?->name ?? '—' }}</td>
                                    <td>
                                        <button
                                            type="button"
                                            class="btn-detalle"
                                            data-detalle-url="{{ $m->detalle_url }}"
                                            data-dialog-title="{{ e($m->dialog_title) }}"
                                        >
                                            Ver detalle
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($movimientos->hasPages())
                    <nav class="pagination-wrap" aria-label="Paginación del historial">
                        @if ($movimientos->onFirstPage())
                            <span class="page-now" style="opacity: 0.45">← Anterior</span>
                        @else
                            <a href="{{ $movimientos->previousPageUrl() }}">← Anterior</a>
                        @endif
                        <span class="page-now">Página {{ $movimientos->currentPage() }} de {{ $movimientos->lastPage() }}</span>
                        @if ($movimientos->hasMorePages())
                            <a href="{{ $movimientos->nextPageUrl() }}">Siguiente →</a>
                        @else
                            <span class="page-now" style="opacity: 0.45">Siguiente →</span>
                        @endif
                    </nav>
                @endif
            @endif
        </section>

        <div class="hist-backdrop" id="hist-backdrop" role="presentation" aria-hidden="true" hidden>
            <div class="hist-dialog" role="dialog" aria-modal="true" aria-labelledby="hist-dialog-title" id="hist-dialog">
                <div class="hist-dialog__head">
                    <h2 id="hist-dialog-title">Detalle del despacho</h2>
                </div>
                <div class="hist-dialog__body" id="hist-dialog-body">
                    <p class="muted" style="margin: 0">Cargando…</p>
                </div>
                <button
                    type="button"
                    id="hist-btn-ir-arriba"
                    class="btn-ir-arriba"
                    title="Ir al inicio"
                    aria-label="Volver al inicio del listado"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 19V5" />
                        <path d="M5 12l7-7 7 7" />
                    </svg>
                </button>
                <div class="hist-dialog__foot">
                    <button type="button" class="btn-close-hist" id="hist-dialog-close">Cerrar</button>
                </div>
            </div>
        </div>

        <script>
            (function () {
                // Filtros same-origin (no depender de APP_URL / route absoluto en el server).
                var filterForm = document.getElementById('hist-filters');
                if (filterForm) {
                    filterForm.addEventListener('submit', function (ev) {
                        var params = new URLSearchParams();
                        var fd = new FormData(filterForm);
                        fd.forEach(function (value, key) {
                            var v = String(value == null ? '' : value).trim();
                            if (v === '') {
                                return;
                            }
                            params.set(key, v);
                        });
                        var qs = params.toString();
                        ev.preventDefault();
                        window.location.assign(
                            qs ? '/historia-despacho-lenguas?' + qs : '/historia-despacho-lenguas',
                        );
                    });
                }

                var backdrop = document.getElementById('hist-backdrop');
                var bodyEl = document.getElementById('hist-dialog-body');
                var closeBtn = document.getElementById('hist-dialog-close');
                var dialog = document.getElementById('hist-dialog');
                var btnArriba = document.getElementById('hist-btn-ir-arriba');
                var umbralArriba = 120;

                function actualizarBtnArriba() {
                    if (!btnArriba || !bodyEl) return;
                    btnArriba.classList.toggle('is-visible', bodyEl.scrollTop > umbralArriba);
                }

                if (bodyEl && btnArriba) {
                    bodyEl.addEventListener('scroll', actualizarBtnArriba, { passive: true });
                    btnArriba.addEventListener('click', function () {
                        var reducir = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        bodyEl.scrollTo({ top: 0, behavior: reducir ? 'auto' : 'smooth' });
                    });
                }

                function openModal() {
                    backdrop.hidden = false;
                    backdrop.removeAttribute('hidden');
                    backdrop.classList.add('is-open');
                    backdrop.setAttribute('aria-hidden', 'false');
                    document.body.style.overflow = 'hidden';
                    if (bodyEl) bodyEl.scrollTop = 0;
                    actualizarBtnArriba();
                }

                function closeModal() {
                    backdrop.classList.remove('is-open');
                    backdrop.hidden = true;
                    backdrop.setAttribute('hidden', 'hidden');
                    backdrop.setAttribute('aria-hidden', 'true');
                    document.body.style.overflow = '';
                    actualizarBtnArriba();
                }

                function esc(s) {
                    var d = document.createElement('div');
                    d.textContent = s == null ? '' : String(s);
                    return d.innerHTML;
                }

                var dialogTitleEl = document.getElementById('hist-dialog-title');

                function cargarDetalle(url, title) {
                    if (dialogTitleEl && title) {
                        dialogTitleEl.textContent = title;
                    }
                    if (!url || !bodyEl) return;
                    bodyEl.innerHTML = '<p class="muted" style="margin:0">Cargando…</p>';
                    openModal();
                    fetch(url, {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    })
                        .then(function (r) {
                            return r.json();
                        })
                        .then(function (json) {
                            if (!json.ok) {
                                bodyEl.innerHTML =
                                    '<p class="hist-msg-err">' + esc(json.message || 'Error al cargar.') + '</p>';
                                return;
                            }
                            var lineas = json.lineas || [];
                            if (!lineas.length) {
                                bodyEl.innerHTML =
                                    '<p class="muted" style="margin:0">Sin líneas asociadas a este despacho.</p>';
                                return;
                            }
                            function celdaMostrar(v) {
                                if (v == null) return '—';
                                var t = String(v).trim();
                                return t === '' ? '—' : t;
                            }
                            var wrap = document.createElement('div');
                            wrap.style.overflowX = 'auto';
                            var table = document.createElement('table');
                            table.className = 'hist-detalle-table';
                            table.setAttribute('aria-label', 'Líneas del despacho');
                            var thead = document.createElement('thead');
                            var thr = document.createElement('tr');
                            [
                                { label: 'Id producto', key: 'id_producto' },
                                { label: 'Propietario', key: 'propietario' },
                                { label: 'Destino', key: 'destino' },
                                { label: 'Programación', key: 'programacion', colClass: 'col-programacion' },
                            ].forEach(function (col) {
                                var th = document.createElement('th');
                                th.scope = 'col';
                                th.textContent = col.label;
                                if (col.colClass) {
                                    th.className = col.colClass;
                                }
                                thr.appendChild(th);
                            });
                            thead.appendChild(thr);
                            var tbody = document.createElement('tbody');
                            lineas.forEach(function (row) {
                                var tr = document.createElement('tr');
                                [
                                    { key: 'id_producto' },
                                    { key: 'propietario' },
                                    { key: 'destino' },
                                    { key: 'programacion', colClass: 'col-programacion' },
                                ].forEach(function (col) {
                                    var td = document.createElement('td');
                                    if (col.colClass) {
                                        td.className = col.colClass;
                                    }
                                    var txt = celdaMostrar(row[col.key]);
                                    if (col.key === 'propietario' && row.es_adicional) {
                                        td.textContent = '';
                                        td.appendChild(document.createTextNode(txt));
                                        td.appendChild(document.createTextNode(' '));
                                        var chip = document.createElement('span');
                                        chip.className = 'chip-adicional';
                                        chip.textContent = 'Adicional';
                                        td.appendChild(chip);
                                    } else if (col.key === 'programacion' && txt !== '—') {
                                        td.textContent = '';
                                        var chipProg = document.createElement('span');
                                        chipProg.className = 'chip-prog';
                                        chipProg.textContent = txt;
                                        td.appendChild(chipProg);
                                    } else {
                                        td.textContent = txt;
                                    }
                                    tr.appendChild(td);
                                });
                                tbody.appendChild(tr);
                            });
                            table.appendChild(thead);
                            table.appendChild(tbody);
                            wrap.appendChild(table);
                            bodyEl.innerHTML = '';
                            var intro = document.createElement('p');
                            intro.className = 'muted';
                            intro.style.margin = '0 0 0.5rem';
                            intro.textContent = lineas.length + ' lengua(s) en este movimiento.';
                            bodyEl.appendChild(intro);
                            bodyEl.appendChild(wrap);
                        })
                        .catch(function () {
                            bodyEl.innerHTML =
                                '<p class="hist-msg-err">No se pudo cargar el detalle. Revise la sesión o la red.</p>';
                        });
                }

                document.querySelectorAll('.btn-detalle').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        cargarDetalle(
                            btn.getAttribute('data-detalle-url'),
                            btn.getAttribute('data-dialog-title')
                        );
                    });
                });

                var abrirParam = new URLSearchParams(window.location.search).get('abrir') || '';
                var abrirMatch = /^(despacho|desposte):(\d+)$/.exec(abrirParam.trim());
                if (abrirMatch) {
                    var abrirUrl = abrirMatch[1] === 'desposte'
                        ? '/historia-despacho-lenguas/desposte/' + abrirMatch[2] + '/detalle'
                        : '/historia-despacho-lenguas/' + abrirMatch[2] + '/detalle';
                    var abrirTitle = abrirMatch[1] === 'desposte'
                        ? 'Detalle — Planta de Desposte'
                        : 'Detalle del despacho';
                    cargarDetalle(abrirUrl, abrirTitle);
                }

                if (closeBtn) closeBtn.addEventListener('click', closeModal);
                if (backdrop) {
                    backdrop.addEventListener('click', function (e) {
                        if (e.target === backdrop) closeModal();
                    });
                }
                if (dialog) {
                    dialog.addEventListener('click', function (e) {
                        e.stopPropagation();
                    });
                }
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && backdrop && backdrop.classList.contains('is-open')) {
                        closeModal();
                    }
                });
            })();
        </script>
    </body>
</html>

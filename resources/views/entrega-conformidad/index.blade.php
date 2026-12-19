<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <title>Entrega de Conformidad — {{ config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />
        <style>
            :root {
                --brand-rose: #f9dff8;
                --brand-green: #7ce8ad;
                --welcome-base: #050807;
                --welcome-surface: rgba(6, 18, 14, 0.78);
                --green-deep: #1a5c40;
                --text: #f4fffa;
            }
            * {
                box-sizing: border-box;
            }
            body {
                margin: 0;
                min-height: 100vh;
                min-height: 100dvh;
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
                align-items: flex-start;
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
                max-width: 48rem;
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
            .link-menu:hover {
                background: color-mix(in srgb, var(--brand-rose) 16%, transparent);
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
            .listado-toolbar {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.65rem 1rem;
                margin: 0 0 1rem;
            }
            .listado-toolbar .muted {
                margin: 0;
            }
            .listado-actions {
                display: flex;
                flex-wrap: wrap;
                gap: 0.45rem;
                align-items: center;
            }
            .listado-buscar {
                margin: 0 0 1rem;
            }
            .listado-buscar label {
                display: block;
                margin: 0 0 0.35rem;
                font-size: 0.78rem;
                font-weight: 700;
                letter-spacing: 0.02em;
            }
            .listado-buscar input[type="search"] {
                width: 100%;
                font: inherit;
                font-size: 0.95rem;
                padding: 0.7rem 0.9rem;
                border-radius: 0.75rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
                background: rgba(0, 0, 0, 0.28);
                color: var(--text);
            }
            .listado-buscar input[type="search"]::placeholder {
                color: color-mix(in srgb, var(--text) 48%, transparent);
            }
            .listado-buscar input[type="search"]:focus {
                outline: 2px solid color-mix(in srgb, var(--brand-green) 55%, transparent);
                outline-offset: 1px;
            }
            .btn-vista {
                font-size: 0.82rem;
                font-weight: 600;
                color: var(--brand-rose);
                text-decoration: none;
                padding: 0.38rem 0.75rem;
                border-radius: 9999px;
                border: 1px solid color-mix(in srgb, var(--brand-rose) 45%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 8%, transparent);
            }
            .btn-vista:hover {
                background: color-mix(in srgb, var(--brand-rose) 16%, transparent);
            }
            .btn-vista.is-active {
                text-decoration: underline;
                text-underline-offset: 3px;
                background: color-mix(in srgb, var(--brand-rose) 18%, transparent);
                border-color: color-mix(in srgb, var(--brand-rose) 70%, transparent);
                color: #fff;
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
            table.data tr.row-nuevo > td {
                text-decoration: underline;
                text-underline-offset: 3px;
                text-decoration-color: color-mix(in srgb, var(--brand-rose) 90%, #fff);
                text-decoration-thickness: 2px;
            }
            .chip-nuevo {
                display: inline-block;
                margin-left: 0.35rem;
                padding: 0.1rem 0.4rem;
                border-radius: 9999px;
                font-size: 0.62rem;
                font-weight: 800;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                vertical-align: middle;
                background: color-mix(in srgb, var(--brand-rose) 28%, transparent);
                color: #ffe9fc;
            }
            table.data th.col-empresa,
            table.data td.col-empresa {
                min-width: 8rem;
                max-width: 16rem;
                white-space: normal;
                word-break: break-word;
                overflow-wrap: anywhere;
            }
            .btn-pdf {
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
                text-decoration: none;
                background: linear-gradient(145deg, var(--brand-green), color-mix(in srgb, var(--brand-green) 72%, var(--green-deep)));
            }
            a.btn-pdf,
            button.btn-pdf {
                font-size: 1.35rem;
                line-height: 1;
                padding: 0.28rem 0.5rem;
                text-transform: none;
                letter-spacing: normal;
            }
            button.btn-pdf {
                appearance: none;
            }
            .acciones-despacho {
                display: inline-flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.35rem;
            }
            .estado-chip {
                display: inline-block;
                padding: 0.12rem 0.45rem;
                border-radius: 9999px;
                font-size: 0.62rem;
                font-weight: 800;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                white-space: nowrap;
            }
            .estado-chip--alistando {
                background: color-mix(in srgb, #f0c674 28%, transparent);
                color: #ffeec5;
            }
            .estado-chip--sin-avance {
                background: color-mix(in srgb, #ff8f8f 22%, transparent);
                color: #ffd9d9;
            }
            .estado-chip--despachado {
                background: color-mix(in srgb, var(--brand-green) 28%, transparent);
                color: #e8f6ef;
            }
            .btn-pdf:hover {
                filter: brightness(1.06);
            }
            .btn-pdf[disabled],
            .btn-pdf.is-disabled {
                opacity: 0.45;
                pointer-events: none;
                cursor: not-allowed;
            }
            .pagination-wrap {
                margin-top: 1rem;
                font-size: 0.85rem;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 0.65rem 1rem;
            }
            .pagination-wrap[hidden] {
                display: none;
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
            /* Manifiesto PNG (off-screen clone para html2canvas) */
            #manifiesto-png-staging {
                position: fixed;
                left: -12000px;
                top: 0;
                width: 820px;
                z-index: 0;
                pointer-events: none;
                overflow: hidden;
            }
            #manifiesto-png-staging .captura-root {
                box-sizing: border-box;
                width: 820px;
                padding: 1.25rem 1.5rem 1.5rem;
                background: #fff;
                font-family: Arial, Helvetica, sans-serif;
                font-size: 11pt;
                color: #111;
            }
            #manifiesto-png-staging .meta {
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                align-items: flex-start;
                gap: 0.75rem 1.5rem;
                margin-bottom: 1rem;
            }
            #manifiesto-png-staging .meta dl {
                margin: 0;
            }
            #manifiesto-png-staging .meta dt {
                font-weight: 700;
                display: inline;
            }
            #manifiesto-png-staging .meta dd {
                display: inline;
                margin: 0;
            }
            #manifiesto-png-staging .meta-right {
                text-align: right;
            }
            #manifiesto-png-staging table.manifest {
                width: 100%;
                border-collapse: collapse;
                border: 1px solid #000;
            }
            #manifiesto-png-staging table.manifest th,
            #manifiesto-png-staging table.manifest td {
                border: 1px solid #000;
                padding: 0.4rem 0.5rem;
                vertical-align: top;
            }
            #manifiesto-png-staging table.manifest thead th {
                background: #1a5c40;
                color: #fff;
                font-weight: 700;
                text-align: center;
                text-transform: uppercase;
                letter-spacing: 0.02em;
            }
            #manifiesto-png-staging table.manifest tbody tr:nth-child(even) {
                background: #f0f0f0;
            }
            #manifiesto-png-staging table.manifest tbody tr:nth-child(odd) {
                background: #fff;
            }
            #manifiesto-png-staging .col-destino {
                width: 22%;
                text-align: center;
                font-weight: 700;
            }
            #manifiesto-png-staging .col-direccion {
                text-align: left;
                font-weight: 400;
            }
            .import-card {
                max-width: 90rem;
                margin: 0 auto 1rem;
                background: var(--welcome-surface);
                padding: 1rem 1.25rem 1.15rem;
                border-radius: 1.15rem;
                border: 1px dashed color-mix(in srgb, var(--brand-green) 45%, transparent);
                transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
            }
            .import-card.is-dragover {
                border-color: var(--brand-green);
                border-style: solid;
                background: color-mix(in srgb, var(--brand-green) 14%, var(--welcome-surface));
                box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand-green) 28%, transparent);
            }
            .import-card h2 {
                margin: 0 0 0.35rem;
                font-size: 0.98rem;
                font-weight: 750;
            }
            .import-card .hint {
                margin: 0 0 0.85rem;
                font-size: 0.8rem;
                line-height: 1.4;
                color: color-mix(in srgb, var(--text) 70%, transparent);
            }
            .import-card .drop-hint {
                margin: 0 0 0.75rem;
                font-size: 0.78rem;
                font-weight: 650;
                color: color-mix(in srgb, var(--brand-green) 85%, var(--text));
            }
            .import-form {
                display: flex;
                flex-wrap: wrap;
                gap: 0.65rem 0.85rem;
                align-items: flex-end;
            }
            .import-form label {
                display: block;
                font-size: 0.75rem;
                font-weight: 650;
                margin-bottom: 0.3rem;
                opacity: 0.9;
            }
            .import-form input[type="file"] {
                color: var(--text);
                font-size: 0.82rem;
                max-width: 100%;
            }
            .import-file-name {
                margin: 0.55rem 0 0;
                font-size: 0.8rem;
                color: color-mix(in srgb, var(--text) 78%, transparent);
                word-break: break-all;
            }
            .btn-importar {
                appearance: none;
                border: 1px solid color-mix(in srgb, var(--brand-green) 55%, transparent);
                background: color-mix(in srgb, var(--brand-green) 22%, transparent);
                color: var(--text);
                font-weight: 750;
                font-size: 0.88rem;
                padding: 0.55rem 1.15rem;
                border-radius: 9999px;
                cursor: pointer;
                min-height: 42px;
            }
            .btn-importar:hover { filter: brightness(1.06); }
            .alert {
                margin: 0 0 0.85rem;
                padding: 0.6rem 0.85rem;
                border-radius: 0.75rem;
                font-size: 0.85rem;
            }
            .alert--ok {
                background: color-mix(in srgb, var(--brand-green) 18%, transparent);
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
            }
            .alert--err {
                background: color-mix(in srgb, #ff8f8f 18%, transparent);
                border: 1px solid color-mix(in srgb, #ff8f8f 40%, transparent);
            }
            .estado-chip--pendiente {
                background: color-mix(in srgb, #f0c674 28%, transparent);
                color: #ffeec5;
            }
            .doc-modal-backdrop {
                display: none;
                position: fixed;
                inset: 0;
                z-index: 80;
                background: rgba(0, 0, 0, 0.72);
                align-items: stretch;
                justify-content: center;
                padding: 0.55rem;
            }
            .doc-modal-backdrop.is-open { display: flex; }
            .doc-modal {
                width: min(96vw, 1200px);
                height: min(96vh, 1400px);
                display: flex;
                flex-direction: column;
                overflow: hidden;
                background: #0b1612;
                border-radius: 0.85rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
                box-shadow: 0 18px 50px rgba(0, 0, 0, 0.45);
                padding: 0.75rem 0.85rem 0.85rem;
            }
            .doc-modal__title {
                margin: 0 0 0.55rem;
                font-size: 1.05rem;
                font-weight: 750;
                flex: 0 0 auto;
            }
            .doc-modal__meta {
                margin: 0 0 0.55rem;
                font-size: 0.78rem;
                color: color-mix(in srgb, var(--text) 72%, transparent);
                flex: 0 0 auto;
            }
            .doc-frame-wrap {
                flex: 1 1 auto;
                min-height: 0;
                border-radius: 0.45rem;
                overflow: hidden;
                background: #525659;
                border: 1px solid color-mix(in srgb, var(--brand-green) 25%, transparent);
            }
            .doc-frame-wrap iframe {
                width: 100%;
                height: 100%;
                border: 0;
                background: #fff;
            }
            .doc-modal__actions {
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
                margin-top: 0.75rem;
                flex: 0 0 auto;
            }
            .doc-modal__actions button {
                appearance: none;
                border-radius: 9999px;
                border: 1px solid color-mix(in srgb, var(--brand-green) 45%, transparent);
                background: color-mix(in srgb, var(--brand-green) 18%, transparent);
                color: var(--text);
                font-weight: 700;
                font-size: 0.82rem;
                padding: 0.5rem 0.95rem;
                cursor: pointer;
            }
            .doc-modal__actions button:disabled {
                opacity: 0.45;
                cursor: not-allowed;
            }
            .doc-modal__actions .btn-cerrar {
                border-color: color-mix(in srgb, var(--brand-rose) 45%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 12%, transparent);
                margin-left: auto;
            }
        </style>
    </head>
    <body>
        @include('partials.logo-institucional')
        <header class="page-bar">
            <div>
                <h1>Entrega de Conformidad</h1>
                <p class="sub">
                    Genere el PDF con el Acta de conformidad: resumen del transporte, nota legal y detalle por lengua
                    (código, descripción, fecha de beneficio del ingreso y destino).
                </p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                @include('partials.link-volver')
                <a class="link-menu" href="{{ route('menu') }}">← Menú</a>
            </div>
        </header>

        @php
            $importaciones = $importaciones ?? collect();
        @endphp

        <section class="import-card" id="import-drop-zone" aria-label="Importar Excel de despacho">
            <h2>Importar Excel de despacho</h2>
            <p class="drop-hint">Arrastre el archivo a cualquier parte de esta tarjeta, o elíjalo con el botón.</p>
            @if (session('import_ok'))
                <p class="alert alert--ok">{{ session('import_ok') }}</p>
            @endif
            @if (session('import_error'))
                <p class="alert alert--err">{{ session('import_error') }}</p>
            @endif
            @if ($errors->any())
                <p class="alert alert--err">{{ $errors->first() }}</p>
            @endif
            <form
                class="import-form"
                id="import-excel-form"
                method="post"
                action="{{ route('entrega.conformidad.importar.store') }}"
                enctype="multipart/form-data"
            >
                @csrf
                <div style="flex:1 1 16rem;">
                    <label for="excel_file">Archivo Excel (.xls / .xlsx)</label>
                    <input
                        id="excel_file"
                        name="excel_file"
                        type="file"
                        accept=".xls,.xlsx,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                        required
                    >
                    <p class="import-file-name" id="import-file-name" hidden></p>
                </div>
                <button class="btn-importar" type="submit">Importar</button>
            </form>
        </section>
        <script>
            (function () {
                var zone = document.getElementById('import-drop-zone');
                var input = document.getElementById('excel_file');
                var nameEl = document.getElementById('import-file-name');
                if (!zone || !input) {
                    return;
                }

                var dragDepth = 0;

                function isExcelFile(file) {
                    if (!file || !file.name) {
                        return false;
                    }
                    var n = String(file.name).toLowerCase();
                    return n.endsWith('.xls') || n.endsWith('.xlsx');
                }

                function showName(file) {
                    if (!nameEl) {
                        return;
                    }
                    if (!file) {
                        nameEl.hidden = true;
                        nameEl.textContent = '';
                        return;
                    }
                    nameEl.hidden = false;
                    nameEl.textContent = 'Seleccionado: ' + file.name;
                }

                function assignFile(file) {
                    if (!isExcelFile(file)) {
                        alert('Solo se aceptan archivos .xls o .xlsx.');
                        return;
                    }
                    try {
                        var dt = new DataTransfer();
                        dt.items.add(file);
                        input.files = dt.files;
                        showName(file);
                    } catch (eAssign) {
                        alert('No se pudo cargar el archivo arrastrado. Use el selector de archivos.');
                    }
                }

                zone.addEventListener('dragenter', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    dragDepth += 1;
                    zone.classList.add('is-dragover');
                });
                zone.addEventListener('dragover', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    if (ev.dataTransfer) {
                        ev.dataTransfer.dropEffect = 'copy';
                    }
                    zone.classList.add('is-dragover');
                });
                zone.addEventListener('dragleave', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    dragDepth = Math.max(0, dragDepth - 1);
                    if (dragDepth === 0) {
                        zone.classList.remove('is-dragover');
                    }
                });
                zone.addEventListener('drop', function (ev) {
                    ev.preventDefault();
                    ev.stopPropagation();
                    dragDepth = 0;
                    zone.classList.remove('is-dragover');
                    var files = ev.dataTransfer && ev.dataTransfer.files ? ev.dataTransfer.files : null;
                    if (!files || !files.length) {
                        return;
                    }
                    assignFile(files[0]);
                });

                input.addEventListener('change', function () {
                    showName(input.files && input.files[0] ? input.files[0] : null);
                });
            })();
        </script>

        <section class="sheet">
            <div class="listado-toolbar">
                <p class="muted" id="listado-resumen">
                    @if ($viendoTodos)
                        Mostrando <strong>todos</strong> los despachos.
                    @else
                        Mostrando despachos de <strong>{{ $mesEtiqueta }}</strong>.
                    @endif
                    @if (! $despachos->isEmpty())
                        · <strong id="listado-despachos-total">{{ $despachos->total() }}</strong> despacho(s). Página
                        <span id="listado-pagina-actual">{{ $despachos->currentPage() }}</span> de
                        <span id="listado-pagina-total">{{ $despachos->lastPage() }}</span>.
                    @endif
                    @if ($busqueda !== '')
                        · Búsqueda: <strong id="listado-busqueda-texto">{{ $busqueda }}</strong>.
                    @endif
                    <span id="importaciones-pendientes-meta"@if ($importaciones->isEmpty()) style="display:none;" @endif>
                        · <strong id="importaciones-pendientes-count">{{ $importaciones->count() }}</strong> importación(es) pendiente(s).
                    </span>
                </p>
                <div class="listado-actions">
                    <a
                        class="btn-vista {{ ! $viendoTodos ? 'is-active' : '' }}"
                        id="btn-mes-actual"
                        href="{{ route('entrega.conformidad', array_filter(['q' => $busqueda !== '' ? $busqueda : null])) }}"
                        @if (! $viendoTodos) aria-current="page" @endif
                    >Mes actual</a>
                    <a
                        class="btn-vista {{ $viendoTodos ? 'is-active' : '' }}"
                        id="btn-ver-todos"
                        href="{{ route('entrega.conformidad', array_filter(['todos' => 1, 'q' => $busqueda !== '' ? $busqueda : null])) }}"
                        @if ($viendoTodos) aria-current="page" @endif
                    >Ver todos</a>
                </div>
            </div>

            <form class="listado-buscar" method="get" action="{{ route('entrega.conformidad') }}" role="search" autocomplete="off">
                @if ($viendoTodos)
                    <input type="hidden" name="todos" value="1" />
                @endif
                <label for="despachos-buscar">Buscar despachos</label>
                <input
                    id="despachos-buscar"
                    type="search"
                    name="q"
                    value="{{ $busqueda }}"
                    maxlength="80"
                    placeholder="N°, placa, conductor, operador, código o fecha"
                    @if ($busqueda !== '') autofocus @endif
                />
            </form>

            @if ($despachos->isEmpty() && $importaciones->isEmpty() && empty($alistamientos))
                <p class="muted" id="despachos-sin-resultados">
                    @if ($busqueda !== '')
                        No hay despachos que coincidan con <strong>{{ $busqueda }}</strong>.
                    @elseif ($viendoTodos)
                        No hay despachos registrados. Importe un Excel o espere un despacho finalizado.
                    @else
                        No hay despachos en {{ $mesEtiqueta }}. Use <strong>Ver todos</strong> o importe un Excel arriba.
                    @endif
                </p>
            @else
                @if (! empty($alistamientos))
                    <p class="muted" id="alistamientos-resumen" style="margin-bottom:0.5rem;">
                        Alistamientos en curso: <strong>{{ count($alistamientos) }}</strong>.
                    </p>
                    <div class="table-wrap" id="alistamientos-wrap" style="margin-bottom:1rem;">
                        <table class="data">
                            <thead>
                                <tr>
                                    <th>Fecha inicio</th>
                                    <th class="col-empresa">Operador Logistico</th>
                                    <th>Conductor</th>
                                    <th>Placa</th>
                                    <th>Lenguas</th>
                                    <th>Estado</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody id="alistamientos-tbody">
                                @foreach ($alistamientos as $a)
                                    @php
                                        $sinAvance = empty($a['activity_at']) || ((int) ($a['activity_count'] ?? 0) <= 0);
                                        $totalLenguas = (int) ($a['lenguas_total'] ?? 0);
                                        $alistadasLenguas = (int) ($a['lenguas_alistadas'] ?? 0);
                                        if ($alistadasLenguas > 0) {
                                            $sinAvance = false;
                                        }
                                        $lenguasTxt = $alistadasLenguas.'/'.$totalLenguas;
                                    @endphp
                                    <tr>
                                        <td>{{ ! empty($a['opened_at']) ? \Carbon\Carbon::parse($a['opened_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') : '—' }}</td>
                                        <td class="col-empresa">{{ ! empty($a['empresa']) ? $a['empresa'] : '—' }}</td>
                                        <td>{{ ! empty($a['conductor']) ? $a['conductor'] : '—' }}</td>
                                        <td>{{ ! empty($a['placa']) ? $a['placa'] : '—' }}</td>
                                        <td title="Alistadas / total del vehículo">{{ $lenguasTxt }}</td>
                                        <td>
                                            @if ($sinAvance)
                                                <span class="estado-chip estado-chip--sin-avance" title="Checklist abierto sin lecturas todavía">Alistando (sin avance)</span>
                                            @else
                                                <span class="estado-chip estado-chip--alistando" title="Checklist activo con lecturas registradas">Alistando</span>
                                            @endif
                                        </td>
                                        <td>{{ ! empty($a['user_name']) ? $a['user_name'] : '—' }}</td>
                                        <td><span class="btn-pdf is-disabled" aria-disabled="true">En proceso</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="muted" id="alistamientos-resumen" style="margin-bottom:0.5rem; display:none;"></p>
                    <div class="table-wrap" id="alistamientos-wrap" style="margin-bottom:1rem; display:none;">
                        <table class="data">
                            <thead>
                                <tr>
                                    <th>Fecha inicio</th>
                                    <th class="col-empresa">Operador Logistico</th>
                                    <th>Conductor</th>
                                    <th>Placa</th>
                                    <th>Lenguas</th>
                                    <th>Estado</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody id="alistamientos-tbody"></tbody>
                        </table>
                    </div>
                @endif
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Fecha despacho</th>
                                <th class="col-empresa">Operador Logistico</th>
                                <th>Conductor</th>
                                <th>Placa</th>
                                <th>Lenguas</th>
                                <th>Estado</th>
                                <th>Usuario</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody id="despachos-tbody">
                            @foreach ($importaciones as $imp)
                                @php
                                    $operadorImp = \App\Models\DespachoOperadorPlaca::operadorPorPlaca((string) ($imp->placa ?? ''));
                                    $pdfImpUrl = route('entrega.conformidad.importacion.pdf', $imp);
                                    $jsonImpUrl = route('entrega.conformidad.importacion.destinos_manifest_json', $imp);
                                    $numeroImp = $imp->numeroConsecutivo();
                                @endphp
                                <tr
                                    data-importacion-id="{{ $imp->id }}"
                                    data-numero="{{ $numeroImp }}"
                                    class="js-open-doc-modal"
                                    data-doc-kind="importacion"
                                    data-placa="{{ $imp->placa }}"
                                    data-conductor="{{ $imp->conductor }}"
                                    data-empresa="{{ $operadorImp }}"
                                    data-destino="{{ $imp->destino_general }}"
                                    data-archivo="{{ $imp->archivo_original }}"
                                    data-lenguas="{{ (int) $imp->total_en_inventario }}"
                                    data-pdf-url="{{ $pdfImpUrl }}"
                                    data-json-url="{{ $jsonImpUrl }}"
                                    style="cursor:pointer;"
                                >
                                    <td><strong>{{ $numeroImp }}</strong></td>
                                    <td>{{ $imp->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="col-empresa">{{ $operadorImp !== '' ? $operadorImp : '—' }}</td>
                                    <td>{{ $imp->conductor !== null && $imp->conductor !== '' ? $imp->conductor : '—' }}</td>
                                    <td>{{ $imp->placa !== null && $imp->placa !== '' ? $imp->placa : '—' }}</td>
                                    <td>{{ (int) $imp->total_en_inventario }}</td>
                                    <td>
                                        <span class="estado-chip estado-chip--pendiente">
                                            {{ $imp->estado === 'en_alistamiento' ? 'En alistamiento' : 'Pendiente' }}
                                        </span>
                                    </td>
                                    <td>{{ $imp->user?->name ?? '—' }}</td>
                                    <td>
                                        <button
                                            type="button"
                                            class="btn-pdf js-open-doc-modal"
                                            data-doc-kind="importacion"
                                            data-placa="{{ $imp->placa }}"
                                            data-conductor="{{ $imp->conductor }}"
                                            data-empresa="{{ $operadorImp }}"
                                            data-destino="{{ $imp->destino_general }}"
                                            data-archivo="{{ $imp->archivo_original }}"
                                            data-lenguas="{{ (int) $imp->total_en_inventario }}"
                                            data-pdf-url="{{ $pdfImpUrl }}"
                                            data-json-url="{{ $jsonImpUrl }}"
                                            title="Ver documento / imprimir"
                                        >
                                            📄
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                            @foreach ($despachos as $d)
                                @php
                                    $empresaDesp = trim((string) ($d->empresa ?? ''));
                                    if ($empresaDesp === '') {
                                        $empresaDesp = \App\Models\DespachoOperadorPlaca::operadorPorPlaca((string) ($d->placa ?? ''));
                                    }
                                    $numeroDesp = $d->numeroOperativo();
                                @endphp
                                <tr
                                    data-despacho-id="{{ $d->id }}"
                                    data-numero="{{ $numeroDesp }}"
                                    class="js-open-doc-modal"
                                    data-doc-kind="despacho"
                                    data-placa="{{ $d->placa }}"
                                    data-conductor="{{ $d->conductor }}"
                                    data-empresa="{{ $empresaDesp }}"
                                    data-lenguas="{{ (int) ($d->lenguas_count ?? 0) }}"
                                    data-pdf-url="{{ route('entrega.conformidad.pdf', $d) }}"
                                    data-json-url="{{ route('entrega.conformidad.destinos_manifest_json', $d) }}"
                                    style="cursor:pointer;"
                                >
                                    <td><strong>{{ $numeroDesp }}</strong></td>
                                    <td>{{ $d->realizado_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="col-empresa">{{ $empresaDesp !== '' ? $empresaDesp : '—' }}</td>
                                    <td>{{ $d->conductor !== null && $d->conductor !== '' ? $d->conductor : '—' }}</td>
                                    <td>{{ $d->placa !== null && $d->placa !== '' ? $d->placa : '—' }}</td>
                                    <td>{{ (int) ($d->lenguas_count ?? 0) }}</td>
                                    <td><span class="estado-chip estado-chip--despachado">Despachado</span></td>
                                    <td>{{ $d->user?->name ?? '—' }}</td>
                                    <td>
                                        @if ((int) ($d->lenguas_count ?? 0) > 0)
                                            <span class="acciones-despacho">
                                                <button
                                                    type="button"
                                                    class="btn-pdf js-open-doc-modal"
                                                    data-conformidad-action="1"
                                                    data-despacho-id="{{ $d->id }}"
                                                    data-doc-kind="despacho"
                                                    data-placa="{{ $d->placa }}"
                                                    data-conductor="{{ $d->conductor }}"
                                                    data-empresa="{{ $empresaDesp }}"
                                                    data-lenguas="{{ (int) ($d->lenguas_count ?? 0) }}"
                                                    data-pdf-url="{{ route('entrega.conformidad.pdf', $d) }}"
                                                    data-json-url="{{ route('entrega.conformidad.destinos_manifest_json', $d) }}"
                                                    aria-label="Ver documento de conformidad"
                                                    title="Ver / imprimir documento"
                                                >
                                                    📄
                                                </button>
                                                <button
                                                    type="button"
                                                    class="btn-pdf js-open-doc-modal"
                                                    data-conformidad-action="1"
                                                    data-despacho-id="{{ $d->id }}"
                                                    data-doc-kind="despacho"
                                                    data-placa="{{ $d->placa }}"
                                                    data-conductor="{{ $d->conductor }}"
                                                    data-empresa="{{ $empresaDesp }}"
                                                    data-lenguas="{{ (int) ($d->lenguas_count ?? 0) }}"
                                                    data-pdf-url="{{ route('entrega.conformidad.pdf', $d) }}"
                                                    data-json-url="{{ route('entrega.conformidad.destinos_manifest_json', $d) }}"
                                                    aria-label="Imprimir llave de destinos"
                                                    title="Ver documento / llave"
                                                >
                                                    🔑
                                                </button>
                                            </span>
                                        @else
                                            <span class="btn-pdf is-disabled" aria-disabled="true">Sin lenguas</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="muted" id="despachos-sin-resultados" style="display:none; margin-top:0.75rem;"></p>
                <nav
                    class="pagination-wrap"
                    id="despachos-pagination"
                    aria-label="Paginación"
                    @if (! $despachos->hasPages()) hidden @endif
                >
                    @if ($despachos->onFirstPage())
                        <span class="page-now" style="opacity: 0.45">← Anterior</span>
                    @else
                        <a href="{{ $despachos->previousPageUrl() }}">← Anterior</a>
                    @endif
                    <span class="page-now">Página {{ $despachos->currentPage() }} de {{ $despachos->lastPage() }}</span>
                    @if ($despachos->hasMorePages())
                        <a href="{{ $despachos->nextPageUrl() }}">Siguiente →</a>
                    @else
                        <span class="page-now" style="opacity: 0.45">Siguiente →</span>
                    @endif
                </nav>
            @endif
        </section>

        <div id="manifiesto-png-staging" aria-hidden="true"></div>

        <div class="doc-modal-backdrop" id="doc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="doc-modal-title" hidden>
            <div class="doc-modal">
                <h2 class="doc-modal__title" id="doc-modal-title">Entrega de conformidad</h2>
                <p class="doc-modal__meta" id="doc-modal-meta">Vista del documento PDF (igual a la impresión).</p>
                <div class="doc-frame-wrap">
                    <iframe id="doc-pdf-frame" title="Vista previa PDF de conformidad"></iframe>
                </div>
                <div class="doc-modal__actions">
                    <button type="button" id="doc-btn-pdf">Imprimir entrega de conformidad</button>
                    <button type="button" id="doc-btn-llave">Imprimir llave</button>
                    <button type="button" class="btn-cerrar" id="doc-btn-cerrar">Cerrar</button>
                </div>
            </div>
        </div>

        @php
            $abrirPayload = null;
            if (! empty($abrirImportacion)) {
                $opAbrir = \App\Models\DespachoOperadorPlaca::operadorPorPlaca((string) ($abrirImportacion->placa ?? ''));
                $abrirPayload = [
                    'kind' => 'importacion',
                    'numero' => $abrirImportacion->numeroConsecutivo(),
                    'placa' => (string) ($abrirImportacion->placa ?? ''),
                    'conductor' => (string) ($abrirImportacion->conductor ?? ''),
                    'empresa' => $opAbrir !== '' ? $opAbrir : (string) ($abrirImportacion->destino_general ?? ''),
                    'archivo' => (string) ($abrirImportacion->archivo_original ?? ''),
                    'lenguas' => (int) $abrirImportacion->total_en_inventario,
                    'pdf_url' => route('entrega.conformidad.importacion.pdf', $abrirImportacion),
                    'json_url' => route('entrega.conformidad.importacion.destinos_manifest_json', $abrirImportacion),
                    'despacho_id' => 'imp-'.$abrirImportacion->id,
                ];
            }
        @endphp

        @if (! $despachos->isEmpty() || $importaciones->isNotEmpty())
            <script>
                window.entregaConformidadAlistamientosEstadoUrl = @json(route('entrega.conformidad.alistamientos_estado', [], false));
                window.entregaConformidadDespachosEstadoUrl = @json(route('entrega.conformidad.despachos_estado', [], false));
                window.entregaConformidadImportacionesEstadoUrl = @json(route('entrega.conformidad.importaciones_estado', [], false));
                window.entregaConformidadTodosFlag = @json($viendoTodos ? 1 : 0);
                window.entregaConformidadPage = @json((int) $despachos->currentPage());
                window.entregaConformidadBusqueda = @json($busqueda);
                window.entregaConformidadMesEtiqueta = @json($mesEtiqueta);
                window.entregaDocAbrir = @json($abrirPayload);
            </script>
            <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js" crossorigin="anonymous"></script>
            <script>
                (function () {
                    const staging = document.getElementById('manifiesto-png-staging');
                    if (!staging || typeof fetch !== 'function') {
                        return;
                    }

                    let busy = false;

                    function dash(s) {
                        return s !== null && s !== undefined && String(s).trim() !== '' ? String(s) : '—';
                    }

                    function buildManifiestoDom(d) {
                        const root = document.createElement('div');
                        root.className = 'captura-root';

                        const meta = document.createElement('div');
                        meta.className = 'meta';

                        const dl = document.createElement('dl');
                        const row1 = document.createElement('div');
                        const dt1 = document.createElement('dt');
                        dt1.textContent = 'Conductor:';
                        const dd1 = document.createElement('dd');
                        dd1.textContent = dash(d.despacho.conductor);
                        row1.appendChild(dt1);
                        row1.appendChild(dd1);
                        const row2 = document.createElement('div');
                        const dt2 = document.createElement('dt');
                        dt2.textContent = 'Vehículo:';
                        const dd2 = document.createElement('dd');
                        dd2.textContent = dash(d.despacho.placa);
                        row2.appendChild(dt2);
                        row2.appendChild(dd2);
                        dl.appendChild(row1);
                        dl.appendChild(row2);

                        const right = document.createElement('div');
                        right.className = 'meta-right';
                        const strong = document.createElement('strong');
                        strong.textContent = 'N° Destinos:';
                        right.appendChild(strong);
                        right.appendChild(document.createTextNode(' ' + String(d.num_destinos)));

                        meta.appendChild(dl);
                        meta.appendChild(right);

                        const table = document.createElement('table');
                        table.className = 'manifest';
                        table.setAttribute('role', 'table');

                        const thead = document.createElement('thead');
                        const hr = document.createElement('tr');
                        ['Destino', 'Dirección'].forEach(function (label) {
                            const th = document.createElement('th');
                            th.setAttribute('scope', 'col');
                            th.textContent = label;
                            hr.appendChild(th);
                        });
                        thead.appendChild(hr);

                        const tbody = document.createElement('tbody');
                        const filas = Array.isArray(d.filas) ? d.filas : [];
                        if (filas.length === 0) {
                            const tr = document.createElement('tr');
                            const td1 = document.createElement('td');
                            td1.className = 'col-destino';
                            td1.textContent = '—';
                            const td2 = document.createElement('td');
                            td2.className = 'col-direccion';
                            td2.textContent = '—';
                            tr.appendChild(td1);
                            tr.appendChild(td2);
                            tbody.appendChild(tr);
                        } else {
                            filas.forEach(function (fila) {
                                const tr = document.createElement('tr');
                                const td1 = document.createElement('td');
                                td1.className = 'col-destino';
                                td1.textContent = dash(fila.codigo);
                                const td2 = document.createElement('td');
                                td2.className = 'col-direccion';
                                td2.textContent =
                                    fila.direccion !== null &&
                                    fila.direccion !== undefined &&
                                    String(fila.direccion).trim() !== ''
                                        ? String(fila.direccion)
                                        : '—';
                                tr.appendChild(td1);
                                tr.appendChild(td2);
                                tbody.appendChild(tr);
                            });
                        }

                        table.appendChild(thead);
                        table.appendChild(tbody);

                        root.appendChild(meta);
                        root.appendChild(table);
                        return root;
                    }

                    function descargarPng(url, despachoId) {
                        if (busy || typeof html2canvas !== 'function') {
                            if (typeof html2canvas !== 'function') {
                                alert('No se pudo cargar la librería para generar la imagen. Compruebe su conexión.');
                            }
                            return;
                        }
                        busy = true;
                        document.querySelectorAll('.js-manifest-png').forEach(function (b) {
                            b.disabled = true;
                        });

                        fetch(url, {
                            method: 'GET',
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        })
                            .then(function (res) {
                                if (!res.ok) {
                                    throw new Error('HTTP ' + res.status);
                                }
                                return res.json();
                            })
                            .then(function (data) {
                                while (staging.firstChild) {
                                    staging.removeChild(staging.firstChild);
                                }
                                const root = buildManifiestoDom(data);
                                staging.appendChild(root);
                                return html2canvas(root, {
                                    scale: 2,
                                    backgroundColor: '#ffffff',
                                    logging: false,
                                    useCORS: true,
                                });
                            })
                            .then(function (canvas) {
                                return new Promise(function (resolve, reject) {
                                    canvas.toBlob(
                                        function (blob) {
                                            while (staging.firstChild) {
                                                staging.removeChild(staging.firstChild);
                                            }
                                            if (!blob) {
                                                reject(new Error('blob'));
                                                return;
                                            }
                                            const a = document.createElement('a');
                                            a.href = URL.createObjectURL(blob);
                                            a.download = 'destinos-despacho-' + despachoId + '.png';
                                            a.rel = 'noopener';
                                            document.body.appendChild(a);
                                            a.click();
                                            document.body.removeChild(a);
                                            URL.revokeObjectURL(a.href);
                                            resolve();
                                        },
                                        'image/png',
                                        0.95,
                                    );
                                });
                            })
                            .catch(function () {
                                while (staging.firstChild) {
                                    staging.removeChild(staging.firstChild);
                                }
                                alert('No se pudo generar el manifiesto. Intente de nuevo o recargue la página.');
                            })
                            .finally(function () {
                                busy = false;
                                document.querySelectorAll('.js-manifest-png').forEach(function (b) {
                                    b.disabled = false;
                                });
                            });
                    }

                    window.entregaDescargarLlavePng = descargarPng;
                })();
            </script>
            <script>
                (function () {
                    var backdrop = document.getElementById('doc-modal-backdrop');
                    if (!backdrop) {
                        return;
                    }
                    var btnPdf = document.getElementById('doc-btn-pdf');
                    var btnLlave = document.getElementById('doc-btn-llave');
                    var btnCerrar = document.getElementById('doc-btn-cerrar');
                    var frame = document.getElementById('doc-pdf-frame');
                    var metaEl = document.getElementById('doc-modal-meta');
                    var current = { pdfUrl: '', jsonUrl: '', despachoId: '' };

                    function closeModal() {
                        backdrop.classList.remove('is-open');
                        backdrop.hidden = true;
                        if (frame) {
                            frame.removeAttribute('src');
                        }
                        try {
                            var u = new URL(window.location.href);
                            if (u.searchParams.has('importacion')) {
                                u.searchParams.delete('importacion');
                                window.history.replaceState({}, '', u.pathname + (u.search ? u.search : '') + u.hash);
                            }
                        } catch (eHist) {}
                    }

                    function openModal(data) {
                        current.pdfUrl = data.pdfUrl || '';
                        current.jsonUrl = data.jsonUrl || '';
                        current.despachoId = data.despachoId || '';

                        var canPrint = !!current.pdfUrl;
                        btnPdf.disabled = !canPrint;
                        btnLlave.disabled = !current.jsonUrl;

                        var bits = [];
                        if (data.numero) bits.push('N° ' + data.numero);
                        if (data.placa) bits.push('Placa: ' + data.placa);
                        if (data.conductor) bits.push('Conductor: ' + data.conductor);
                        if (data.empresa) bits.push('Operador: ' + data.empresa);
                        if (data.lenguas) bits.push('Lenguas: ' + data.lenguas);
                        if (metaEl) {
                            metaEl.textContent = bits.length
                                ? bits.join(' · ') + ' — Vista PDF igual a la impresión.'
                                : 'Vista del documento PDF (igual a la impresión).';
                        }

                        if (frame) {
                            frame.src = canPrint ? current.pdfUrl : 'about:blank';
                        }

                        backdrop.hidden = false;
                        backdrop.classList.add('is-open');
                    }

                    function readFromEl(el) {
                        return {
                            kind: el.getAttribute('data-doc-kind') || '',
                            numero: el.getAttribute('data-numero') || '',
                            placa: el.getAttribute('data-placa') || '',
                            conductor: el.getAttribute('data-conductor') || '',
                            empresa: el.getAttribute('data-empresa') || '',
                            destino: el.getAttribute('data-destino') || '',
                            archivo: el.getAttribute('data-archivo') || '',
                            lenguas: el.getAttribute('data-lenguas') || '',
                            pdfUrl: el.getAttribute('data-pdf-url') || '',
                            jsonUrl: el.getAttribute('data-json-url') || '',
                            despachoId: el.getAttribute('data-despacho-id') || el.getAttribute('data-importacion-id') || '',
                        };
                    }

                    function markDespachoIfAny(idRaw) {
                        var id = Number(idRaw || 0);
                        if (!id || Number.isNaN(id)) {
                            return;
                        }
                        if (typeof window.entregaMarkDespachoRevisado === 'function') {
                            window.entregaMarkDespachoRevisado(id);
                        }
                    }

                    document.addEventListener('click', function (ev) {
                        var el = ev.target.closest('.js-open-doc-modal');
                        if (!el) {
                            return;
                        }
                        ev.preventDefault();
                        ev.stopPropagation();
                        var data = readFromEl(el);
                        openModal(data);
                        // Abrir documento = ya no necesita chip NUEVO.
                        if ((data.kind || '') === 'despacho') {
                            markDespachoIfAny(data.despachoId);
                        }
                    });

                    btnCerrar.addEventListener('click', closeModal);
                    backdrop.addEventListener('click', function (ev) {
                        if (ev.target === backdrop) {
                            closeModal();
                        }
                    });
                    document.addEventListener('keydown', function (ev) {
                        if (ev.key === 'Escape' && backdrop.classList.contains('is-open')) {
                            closeModal();
                        }
                    });

                    btnPdf.addEventListener('click', function () {
                        if (!current.pdfUrl) {
                            return;
                        }
                        markDespachoIfAny(current.despachoId);
                        // Imprimir el PDF ya cargado en el iframe (misma vista).
                        try {
                            if (frame && frame.contentWindow) {
                                frame.contentWindow.focus();
                                frame.contentWindow.print();
                                return;
                            }
                        } catch (ePrint) {}
                        window.open(current.pdfUrl, '_blank', 'noopener');
                    });

                    btnLlave.addEventListener('click', function () {
                        if (!current.jsonUrl) {
                            return;
                        }
                        markDespachoIfAny(current.despachoId);
                        var id = current.despachoId || 'llave';
                        if (typeof window.entregaDescargarLlavePng === 'function') {
                            window.entregaDescargarLlavePng(current.jsonUrl, id);
                        } else {
                            window.open(current.jsonUrl, '_blank', 'noopener');
                        }
                    });

                    if (window.entregaDocAbrir && typeof window.entregaDocAbrir === 'object') {
                        var a = window.entregaDocAbrir;
                        openModal({
                            numero: a.numero,
                            placa: a.placa,
                            conductor: a.conductor,
                            empresa: a.empresa || a.archivo,
                            destino: a.empresa,
                            archivo: a.archivo,
                            lenguas: a.lenguas,
                            pdfUrl: a.pdf_url || '',
                            jsonUrl: a.json_url || '',
                            despachoId: a.despacho_id || '',
                        });
                    }
                })();
            </script>
            <script>
                (function () {
                    var url = window.entregaConformidadAlistamientosEstadoUrl || '';
                    var wrap = document.getElementById('alistamientos-wrap');
                    var tbody = document.getElementById('alistamientos-tbody');
                    var resumen = document.getElementById('alistamientos-resumen');
                    if (!url || !wrap || !tbody || !resumen || typeof fetch !== 'function') {
                        return;
                    }
                    function esc(s) {
                        var d = document.createElement('div');
                        d.textContent = s == null ? '' : String(s);
                        return d.innerHTML;
                    }
                    function render(rows) {
                        tbody.innerHTML = '';
                        if (!Array.isArray(rows) || rows.length === 0) {
                            wrap.style.display = 'none';
                            resumen.style.display = 'none';
                            return;
                        }
                        wrap.style.display = '';
                        resumen.style.display = '';
                        resumen.innerHTML = 'Alistamientos en curso: <strong>' + rows.length + '</strong>.';
                        rows.forEach(function (r) {
                            var tr = document.createElement('tr');
                            var estadoClass = r.sin_avance ? 'estado-chip estado-chip--sin-avance' : 'estado-chip estado-chip--alistando';
                            var estadoText = r.sin_avance ? 'Alistando (sin avance)' : 'Alistando';
                            var lenguasTxt = r.lenguas_text
                                ? String(r.lenguas_text)
                                : String(Number(r.lenguas_alistadas || 0)) + '/' + String(Number(r.lenguas_total || 0));
                            tr.innerHTML =
                                '<td>' + esc(r.opened_at_text || '—') + '</td>' +
                                '<td class="col-empresa">' + esc(r.empresa || '—') + '</td>' +
                                '<td>' + esc(r.conductor || '—') + '</td>' +
                                '<td>' + esc(r.placa || '—') + '</td>' +
                                '<td title="Alistadas / total del vehículo">' + esc(lenguasTxt) + '</td>' +
                                '<td><span class="' + estadoClass + '">' + estadoText + '</span></td>' +
                                '<td>' + esc(r.user_name || '—') + '</td>' +
                                '<td><span class="btn-pdf is-disabled" aria-disabled="true">En proceso</span></td>';
                            tbody.appendChild(tr);
                        });
                    }
                    function refresh() {
                        var u = new URL(String(url), window.location.href);
                        u.searchParams.set('_', String(Date.now()));
                        var q = String(window.entregaConformidadBusqueda || '').trim();
                        if (q) {
                            u.searchParams.set('q', q);
                        }
                        fetch(u.toString(), {
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        })
                            .then(function (res) { return res.json(); })
                            .then(function (json) {
                                if (!json || !json.ok) return;
                                render(json.rows || []);
                            })
                            .catch(function () {});
                    }
                    window.entregaConformidadRefreshAlistamientos = refresh;
                    refresh();
                    window.setInterval(refresh, 7000);
                })();
            </script>
            <script>
                (function () {
                    var tbody = document.getElementById('despachos-tbody');
                    var url = window.entregaConformidadDespachosEstadoUrl || '';
                    var urlImp = window.entregaConformidadImportacionesEstadoUrl || '';
                    var todos = Number(window.entregaConformidadTodosFlag || 0) === 1 ? 1 : 0;
                    if (!tbody || !url || typeof fetch !== 'function') {
                        return;
                    }

                    function paginaActual() {
                        var page = Number(window.entregaConformidadPage || 1);
                        return Number.isNaN(page) || page <= 0 ? 1 : page;
                    }

                    function busquedaActual() {
                        var input = document.getElementById('despachos-buscar');
                        if (input) {
                            return String(input.value || '').trim();
                        }
                        return String(window.entregaConformidadBusqueda || '').trim();
                    }

                    function urlListado(page) {
                        var u = new URL(window.location.href);
                        u.searchParams.delete('_');
                        if (todos === 1) {
                            u.searchParams.set('todos', '1');
                        } else {
                            u.searchParams.delete('todos');
                        }
                        var q = busquedaActual();
                        if (q) {
                            u.searchParams.set('q', q);
                        } else {
                            u.searchParams.delete('q');
                        }
                        if (page > 1) {
                            u.searchParams.set('page', String(page));
                        } else {
                            u.searchParams.delete('page');
                        }
                        return u.pathname + u.search;
                    }

                    function actualizarResumen(meta) {
                        var resumen = document.getElementById('listado-resumen');
                        if (!resumen || !meta) {
                            return;
                        }
                        var total = Number(meta.total || 0);
                        var current = Number(meta.current_page || 1);
                        var last = Number(meta.last_page || 1);
                        var q = busquedaActual();
                        var html = todos === 1
                            ? 'Mostrando <strong>todos</strong> los despachos.'
                            : 'Mostrando despachos de <strong>' + String(window.entregaConformidadMesEtiqueta || '') + '</strong>.';
                        if (total > 0) {
                            html += ' · <strong id="listado-despachos-total">' + total + '</strong> despacho(s). Página ' +
                                '<span id="listado-pagina-actual">' + current + '</span> de ' +
                                '<span id="listado-pagina-total">' + last + '</span>.';
                        }
                        if (q) {
                            html += ' · Búsqueda: <strong id="listado-busqueda-texto"></strong>.';
                        }
                        html += ' <span id="importaciones-pendientes-meta"' +
                            ((latestImportRows && latestImportRows.length) ? '' : ' style="display:none;"') +
                            '> · <strong id="importaciones-pendientes-count">' +
                            String(latestImportRows ? latestImportRows.length : 0) +
                            '</strong> importación(es) pendiente(s).</span>';
                        resumen.innerHTML = html;
                        var qEl = document.getElementById('listado-busqueda-texto');
                        if (qEl) {
                            qEl.textContent = q;
                        }
                    }

                    function actualizarPaginacion(meta) {
                        var nav = document.getElementById('despachos-pagination');
                        if (!nav || !meta) {
                            return;
                        }
                        var current = Number(meta.current_page || 1);
                        var last = Number(meta.last_page || 1);
                        if (last <= 1) {
                            nav.hidden = true;
                            nav.innerHTML = '';
                            return;
                        }
                        nav.hidden = false;
                        var prev = current <= 1
                            ? '<span class="page-now" style="opacity: 0.45">← Anterior</span>'
                            : '<a href="' + urlListado(current - 1) + '">← Anterior</a>';
                        var next = current >= last
                            ? '<span class="page-now" style="opacity: 0.45">Siguiente →</span>'
                            : '<a href="' + urlListado(current + 1) + '">Siguiente →</a>';
                        nav.innerHTML = prev +
                            '<span class="page-now">Página ' + current + ' de ' + last + '</span>' +
                            next;
                    }

                    function actualizarSinResultados() {
                        var aviso = document.getElementById('despachos-sin-resultados');
                        if (!aviso) {
                            return;
                        }
                        var q = busquedaActual();
                        var sinDespachos = !latestDespachoRows || latestDespachoRows.length === 0;
                        var sinImports = !latestImportRows || latestImportRows.length === 0;
                        if (q && sinDespachos && sinImports) {
                            aviso.style.display = '';
                            aviso.textContent = 'No hay despachos que coincidan con “' + q + '”.';
                        } else {
                            aviso.style.display = 'none';
                            aviso.textContent = '';
                        }
                    }

                    var knownIds = new Set();
                    tbody.querySelectorAll('tr[data-despacho-id]').forEach(function (tr) {
                        knownIds.add(Number(tr.getAttribute('data-despacho-id') || 0));
                    });

                    var reviewedKey = 'entregaConformidad.reviewed';
                    var NUEVO_TTL_MS = 10 * 60 * 1000; // 10 minutos desde realizado_at
                    var reviewed = new Set();
                    var latestDespachoRows = null;
                    var latestImportRows = null;
                    try {
                        var rawReviewed = JSON.parse(localStorage.getItem(reviewedKey) || '[]');
                        if (Array.isArray(rawReviewed)) {
                            rawReviewed.forEach(function (x) { reviewed.add(Number(x)); });
                        }
                    } catch (e) {}

                    function saveSets() {
                        try {
                            localStorage.setItem(reviewedKey, JSON.stringify(Array.from(reviewed)));
                        } catch (e) {}
                    }

                    function esc(s) {
                        var d = document.createElement('div');
                        d.textContent = s == null || String(s).trim() === '' ? '—' : String(s);
                        return d.innerHTML;
                    }

                    function attr(s) {
                        return String(s == null ? '' : s)
                            .replace(/&/g, '&amp;')
                            .replace(/"/g, '&quot;')
                            .replace(/</g, '&lt;');
                    }

                    function esNuevoDespacho(r) {
                        var id = Number(r.id || 0);
                        if (!id || Number(r.lenguas_count || 0) <= 0) {
                            return false;
                        }
                        if (reviewed.has(id)) {
                            return false;
                        }
                        var ts = Number(r.realizado_at_ts || 0);
                        if (!ts) {
                            return false;
                        }
                        return (Date.now() - ts * 1000) < NUEVO_TTL_MS;
                    }

                    function markReviewed(despachoId) {
                        var id = Number(despachoId || 0);
                        if (!id) return;
                        reviewed.add(id);
                        saveSets();
                        var tr = tbody.querySelector('tr[data-despacho-id="' + id + '"]');
                        if (tr) {
                            tr.classList.remove('row-nuevo');
                            var chip = tr.querySelector('.chip-nuevo');
                            if (chip) chip.remove();
                        }
                    }

                    window.entregaMarkDespachoRevisado = markReviewed;

                    document.addEventListener('click', function (ev) {
                        var btn = ev.target.closest('[data-conformidad-action="1"]');
                        if (!btn) return;
                        markReviewed(btn.getAttribute('data-despacho-id'));
                    });

                    function updateImportMeta(count) {
                        var meta = document.getElementById('importaciones-pendientes-meta');
                        var countEl = document.getElementById('importaciones-pendientes-count');
                        if (countEl) countEl.textContent = String(count);
                        if (meta) meta.style.display = count > 0 ? '' : 'none';
                    }

                    function buildImportRow(r) {
                        var tr = document.createElement('tr');
                        var numero = Number(r.numero || 0);
                        tr.setAttribute('data-importacion-id', String(r.id || ''));
                        tr.setAttribute('data-numero', String(numero || ''));
                        tr.classList.add('js-open-doc-modal');
                        tr.setAttribute('data-doc-kind', 'importacion');
                        tr.setAttribute('data-placa', r.placa || '');
                        tr.setAttribute('data-conductor', r.conductor || '');
                        tr.setAttribute('data-empresa', r.empresa || '');
                        tr.setAttribute('data-destino', r.destino || '');
                        tr.setAttribute('data-archivo', r.archivo || '');
                        tr.setAttribute('data-lenguas', String(Number(r.lenguas || 0)));
                        tr.setAttribute('data-pdf-url', r.pdf_url || '');
                        tr.setAttribute('data-json-url', r.json_url || '');
                        tr.style.cursor = 'pointer';

                        var estadoLabel = r.estado_label || (r.estado === 'en_alistamiento' ? 'En alistamiento' : 'Pendiente');
                        tr.innerHTML =
                            '<td><strong>' + (numero > 0 ? String(numero) : '—') + '</strong></td>' +
                            '<td>' + esc(r.created_at_text) + '</td>' +
                            '<td class="col-empresa">' + esc(r.empresa) + '</td>' +
                            '<td>' + esc(r.conductor) + '</td>' +
                            '<td>' + esc(r.placa) + '</td>' +
                            '<td>' + String(Number(r.lenguas || 0)) + '</td>' +
                            '<td><span class="estado-chip estado-chip--pendiente">' + esc(estadoLabel) + '</span></td>' +
                            '<td>' + esc(r.user_name) + '</td>' +
                            '<td><button type="button" class="btn-pdf js-open-doc-modal" data-doc-kind="importacion" data-placa="' + attr(r.placa) + '" data-conductor="' + attr(r.conductor) + '" data-empresa="' + attr(r.empresa) + '" data-destino="' + attr(r.destino) + '" data-archivo="' + attr(r.archivo) + '" data-lenguas="' + String(Number(r.lenguas || 0)) + '" data-pdf-url="' + attr(r.pdf_url) + '" data-json-url="' + attr(r.json_url) + '" title="Ver documento / imprimir">📄</button></td>';
                        return tr;
                    }

                    function appendDespachoRow(r) {
                        var id = Number(r.id || 0);
                        if (!id) return;
                        knownIds.add(id);
                        var esNuevo = esNuevoDespacho(r);

                        var numero = Number(r.numero || 0);
                        var tr = document.createElement('tr');
                        tr.setAttribute('data-despacho-id', String(id));
                        tr.setAttribute('data-numero', String(numero || ''));
                        tr.classList.add('js-open-doc-modal');
                        tr.setAttribute('data-doc-kind', 'despacho');
                        tr.setAttribute('data-placa', r.placa || '');
                        tr.setAttribute('data-conductor', r.conductor || '');
                        tr.setAttribute('data-empresa', r.empresa || '');
                        tr.setAttribute('data-lenguas', String(Number(r.lenguas_count || 0)));
                        tr.setAttribute('data-pdf-url', r.pdf_url || '');
                        tr.setAttribute('data-json-url', r.destinos_json_url || '');
                        tr.style.cursor = 'pointer';
                        if (esNuevo) {
                            tr.classList.add('row-nuevo');
                        }

                        var btnAttrs =
                            ' type="button" class="btn-pdf js-open-doc-modal" data-conformidad-action="1" data-despacho-id="' + id + '"' +
                            ' data-doc-kind="despacho"' +
                            ' data-placa="' + attr(r.placa) + '"' +
                            ' data-conductor="' + attr(r.conductor) + '"' +
                            ' data-empresa="' + attr(r.empresa) + '"' +
                            ' data-lenguas="' + String(Number(r.lenguas_count || 0)) + '"' +
                            ' data-pdf-url="' + attr(r.pdf_url) + '"' +
                            ' data-json-url="' + attr(r.destinos_json_url) + '"';

                        var accionHtml = Number(r.lenguas_count || 0) > 0
                            ? '<span class="acciones-despacho">' +
                              '<button' + btnAttrs + ' aria-label="Ver documento de conformidad" title="Ver / imprimir documento">📄</button>' +
                              '<button' + btnAttrs + ' aria-label="Imprimir llave de destinos" title="Ver documento / llave">🔑</button>' +
                              '</span>'
                            : '<span class="btn-pdf is-disabled" aria-disabled="true">Sin lenguas</span>';

                        var estadoHtml = '<span class="estado-chip estado-chip--despachado">Despachado</span>';
                        if (esNuevo) {
                            estadoHtml += '<span class="chip-nuevo">Nuevo</span>';
                        }

                        tr.innerHTML =
                            '<td><strong>' + (numero > 0 ? String(numero) : '—') + '</strong></td>' +
                            '<td>' + esc(r.realizado_at_text) + '</td>' +
                            '<td class="col-empresa">' + esc(r.empresa) + '</td>' +
                            '<td>' + esc(r.conductor) + '</td>' +
                            '<td>' + esc(r.placa) + '</td>' +
                            '<td>' + String(Number(r.lenguas_count || 0)) + '</td>' +
                            '<td>' + estadoHtml + '</td>' +
                            '<td>' + esc(r.user_name) + '</td>' +
                            '<td>' + accionHtml + '</td>';
                        tbody.appendChild(tr);
                    }

                    function syncImportRowsOnly(imports) {
                        tbody.querySelectorAll('tr[data-importacion-id]').forEach(function (tr) {
                            tr.remove();
                        });
                        var firstDespacho = tbody.querySelector('tr[data-despacho-id]');
                        var frag = document.createDocumentFragment();
                        imports.forEach(function (r) {
                            frag.appendChild(buildImportRow(r));
                        });
                        if (firstDespacho) {
                            tbody.insertBefore(frag, firstDespacho);
                        } else {
                            tbody.appendChild(frag);
                        }
                        updateImportMeta(imports.length);
                    }

                    function rebuildTable() {
                        var imports = Array.isArray(latestImportRows) ? latestImportRows : [];
                        // Hasta el primer poll de despachos, solo sincroniza importaciones (no borra la tabla SSR).
                        if (latestDespachoRows === null) {
                            syncImportRowsOnly(imports);
                            return;
                        }
                        var despachos = latestDespachoRows;
                        tbody.innerHTML = '';
                        imports.forEach(function (r) {
                            tbody.appendChild(buildImportRow(r));
                        });
                        despachos.forEach(appendDespachoRow);
                        updateImportMeta(imports.length);
                        actualizarSinResultados();
                        saveSets();
                    }

                    function refreshDespachos() {
                        var u = new URL(String(url), window.location.href);
                        u.searchParams.set('_', String(Date.now()));
                        u.searchParams.set('todos', String(todos));
                        u.searchParams.set('page', String(paginaActual()));
                        var q = busquedaActual();
                        if (q) {
                            u.searchParams.set('q', q);
                        } else {
                            u.searchParams.delete('q');
                        }
                        fetch(u.toString(), {
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        })
                            .then(function (res) { return res.json(); })
                            .then(function (json) {
                                if (!json || !json.ok) return;
                                latestDespachoRows = json.rows || [];
                                if (json.meta) {
                                    window.entregaConformidadPage = Number(json.meta.current_page || 1);
                                    actualizarResumen(json.meta);
                                    actualizarPaginacion(json.meta);
                                }
                                rebuildTable();
                            })
                            .catch(function () {});
                    }

                    function refreshImportaciones() {
                        if (!urlImp) {
                            latestImportRows = [];
                            rebuildTable();
                            return;
                        }
                        var uImp = new URL(String(urlImp), window.location.href);
                        uImp.searchParams.set('_', String(Date.now()));
                        var qImp = busquedaActual();
                        if (qImp) {
                            uImp.searchParams.set('q', qImp);
                        }
                        fetch(uImp.toString(), {
                            credentials: 'same-origin',
                            headers: {
                                Accept: 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                        })
                            .then(function (res) { return res.json(); })
                            .then(function (json) {
                                if (!json || !json.ok) return;
                                latestImportRows = json.rows || [];
                                rebuildTable();
                            })
                            .catch(function () {});
                    }

                    window.entregaConformidadRefreshDespachos = refreshDespachos;
                    window.entregaConformidadRefreshImportaciones = refreshImportaciones;
                    refreshDespachos();
                    refreshImportaciones();
                    window.setInterval(refreshDespachos, 7000);
                    window.setInterval(refreshImportaciones, 5000);
                    // Reaplicar caducidad de NUEVO (10 min) sin esperar al poll.
                    window.setInterval(function () {
                        if (latestDespachoRows !== null) {
                            rebuildTable();
                        }
                    }, 30000);
                })();
            </script>
        @endif

        <script>
            (function () {
                var input = document.getElementById('despachos-buscar');
                var form = input ? input.form : null;
                if (!input) {
                    return;
                }
                var timer = null;

                function aplicarBusqueda() {
                    var q = String(input.value || '').trim();
                    window.entregaConformidadBusqueda = q;
                    window.entregaConformidadPage = 1;
                    var u = new URL(window.location.href);
                    if (q) {
                        u.searchParams.set('q', q);
                    } else {
                        u.searchParams.delete('q');
                    }
                    u.searchParams.delete('page');
                    window.history.replaceState({}, '', u.toString());

                    var mes = document.getElementById('btn-mes-actual');
                    var todosBtn = document.getElementById('btn-ver-todos');
                    if (mes) {
                        var mesUrl = new URL(mes.href, window.location.href);
                        if (q) mesUrl.searchParams.set('q', q); else mesUrl.searchParams.delete('q');
                        mesUrl.searchParams.delete('page');
                        mes.href = mesUrl.pathname + mesUrl.search;
                    }
                    if (todosBtn) {
                        var todosUrl = new URL(todosBtn.href, window.location.href);
                        todosUrl.searchParams.set('todos', '1');
                        if (q) todosUrl.searchParams.set('q', q); else todosUrl.searchParams.delete('q');
                        todosUrl.searchParams.delete('page');
                        todosBtn.href = todosUrl.pathname + todosUrl.search;
                    }

                    var live = typeof window.entregaConformidadRefreshDespachos === 'function';
                    if (!live) {
                        window.location.assign(u.toString());
                        return;
                    }
                    window.entregaConformidadRefreshDespachos();
                    if (typeof window.entregaConformidadRefreshImportaciones === 'function') {
                        window.entregaConformidadRefreshImportaciones();
                    }
                    if (typeof window.entregaConformidadRefreshAlistamientos === 'function') {
                        window.entregaConformidadRefreshAlistamientos();
                    }
                }

                input.addEventListener('input', function () {
                    window.clearTimeout(timer);
                    timer = window.setTimeout(aplicarBusqueda, 280);
                });
                if (form) {
                    form.addEventListener('submit', function (ev) {
                        ev.preventDefault();
                        window.clearTimeout(timer);
                        aplicarBusqueda();
                    });
                }
            })();
        </script>

    </body>
</html>

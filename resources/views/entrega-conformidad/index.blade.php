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

        <section class="sheet">
            <div class="listado-toolbar">
                <p class="muted">
                    @if ($viendoTodos)
                        Mostrando <strong>todos</strong> los despachos.
                    @else
                        Mostrando despachos de <strong>{{ $mesEtiqueta }}</strong>.
                    @endif
                    @if (! $despachos->isEmpty())
                        · <strong>{{ $despachos->total() }}</strong> despacho(s). Página {{ $despachos->currentPage() }} de
                        {{ $despachos->lastPage() }}.
                    @endif
                </p>
                <div class="listado-actions">
                    <a
                        class="btn-vista {{ ! $viendoTodos ? 'is-active' : '' }}"
                        href="{{ route('entrega.conformidad') }}"
                        @if (! $viendoTodos) aria-current="page" @endif
                    >Mes actual</a>
                    <a
                        class="btn-vista {{ $viendoTodos ? 'is-active' : '' }}"
                        href="{{ route('entrega.conformidad', ['todos' => 1]) }}"
                        @if ($viendoTodos) aria-current="page" @endif
                    >Ver todos</a>
                </div>
            </div>

            @if ($despachos->isEmpty())
                <p class="muted">
                    @if ($viendoTodos)
                        No hay despachos registrados. El documento se habilita cuando exista al menos un despacho
                        finalizado con lenguas asociadas.
                    @else
                        No hay despachos en {{ $mesEtiqueta }}. Use <strong>Ver todos</strong> para consultar el
                        historial completo.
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
                            @foreach ($despachos as $d)
                                <tr data-despacho-id="{{ $d->id }}">
                                    <td>{{ $d->realizado_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</td>
                                    <td class="col-empresa">{{ $d->empresa !== null && $d->empresa !== '' ? $d->empresa : '—' }}</td>
                                    <td>{{ $d->conductor !== null && $d->conductor !== '' ? $d->conductor : '—' }}</td>
                                    <td>{{ $d->placa !== null && $d->placa !== '' ? $d->placa : '—' }}</td>
                                    <td>{{ (int) ($d->lenguas_count ?? 0) }}</td>
                                    <td><span class="estado-chip estado-chip--despachado">Despachado</span></td>
                                    <td>{{ $d->user?->name ?? '—' }}</td>
                                    <td>
                                        @if ((int) ($d->lenguas_count ?? 0) > 0)
                                            <span class="acciones-despacho">
                                                <a
                                                    class="btn-pdf"
                                                    href="{{ route('entrega.conformidad.pdf', $d) }}"
                                                    data-conformidad-action="1"
                                                    data-despacho-id="{{ $d->id }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    aria-label="Generar documento PDF de despacho"
                                                    title="Generar documento PDF"
                                                >
                                                    📄
                                                </a>
                                                <button
                                                    type="button"
                                                    class="btn-pdf js-manifest-png"
                                                    data-conformidad-action="1"
                                                    data-json-url="{{ route('entrega.conformidad.destinos_manifest_json', $d) }}"
                                                    data-despacho-id="{{ $d->id }}"
                                                    aria-label="Descargar manifiesto de destinos como imagen PNG"
                                                    title="Descargar manifiesto de destinos (PNG)"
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
                @if ($despachos->hasPages())
                    <nav class="pagination-wrap" aria-label="Paginación">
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
            @endif
        </section>

        <div id="manifiesto-png-staging" aria-hidden="true"></div>

        @if (! $despachos->isEmpty())
            <script>
                window.entregaConformidadAlistamientosEstadoUrl = @json(route('entrega.conformidad.alistamientos_estado', [], false));
                window.entregaConformidadDespachosEstadoUrl = @json(route('entrega.conformidad.despachos_estado', [], false));
                window.entregaConformidadTodosFlag = @json($viendoTodos ? 1 : 0);
                window.entregaConformidadPage = @json((int) $despachos->currentPage());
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

                    document.addEventListener('click', function (ev) {
                        const btn = ev.target.closest('.js-manifest-png');
                        if (!btn) {
                            return;
                        }
                        const url = btn.getAttribute('data-json-url');
                        const id = btn.getAttribute('data-despacho-id');
                        if (!url || !id) {
                            return;
                        }
                        ev.preventDefault();
                        descargarPng(url, id);
                    });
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
                        fetch(url + '?_=' + Date.now(), {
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
                    refresh();
                    window.setInterval(refresh, 7000);
                })();
            </script>
            <script>
                (function () {
                    var tbody = document.getElementById('despachos-tbody');
                    var url = window.entregaConformidadDespachosEstadoUrl || '';
                    var todos = Number(window.entregaConformidadTodosFlag || 0) === 1 ? 1 : 0;
                    var page = Number(window.entregaConformidadPage || 1);
                    if (!tbody || !url || Number.isNaN(page) || page <= 0 || typeof fetch !== 'function') {
                        return;
                    }

                    var knownIds = new Set();
                    tbody.querySelectorAll('tr[data-despacho-id]').forEach(function (tr) {
                        knownIds.add(Number(tr.getAttribute('data-despacho-id') || 0));
                    });

                    var pendingKey = 'entregaConformidad.pending';
                    var reviewedKey = 'entregaConformidad.reviewed';
                    var pending = new Set();
                    var reviewed = new Set();
                    try {
                        var rawPending = JSON.parse(localStorage.getItem(pendingKey) || '[]');
                        if (Array.isArray(rawPending)) {
                            rawPending.forEach(function (x) { pending.add(Number(x)); });
                        }
                        var rawReviewed = JSON.parse(localStorage.getItem(reviewedKey) || '[]');
                        if (Array.isArray(rawReviewed)) {
                            rawReviewed.forEach(function (x) { reviewed.add(Number(x)); });
                        }
                    } catch (e) {}

                    function saveSets() {
                        try {
                            localStorage.setItem(pendingKey, JSON.stringify(Array.from(pending)));
                            localStorage.setItem(reviewedKey, JSON.stringify(Array.from(reviewed)));
                        } catch (e) {}
                    }

                    function esc(s) {
                        var d = document.createElement('div');
                        d.textContent = s == null || String(s).trim() === '' ? '—' : String(s);
                        return d.innerHTML;
                    }

                    function markReviewed(despachoId) {
                        var id = Number(despachoId || 0);
                        if (!id) return;
                        pending.delete(id);
                        reviewed.add(id);
                        saveSets();
                        var tr = tbody.querySelector('tr[data-despacho-id="' + id + '"]');
                        if (tr) tr.classList.remove('row-nuevo');
                    }

                    document.addEventListener('click', function (ev) {
                        var btn = ev.target.closest('[data-conformidad-action="1"]');
                        if (!btn) return;
                        markReviewed(btn.getAttribute('data-despacho-id'));
                    });

                    function render(rows) {
                        if (!Array.isArray(rows)) return;
                        tbody.innerHTML = '';
                        rows.forEach(function (r) {
                            var id = Number(r.id || 0);
                            if (!id) return;
                            if (!knownIds.has(id)) {
                                knownIds.add(id);
                                if (!reviewed.has(id) && Number(r.lenguas_count || 0) > 0) {
                                    pending.add(id);
                                }
                            }

                            var tr = document.createElement('tr');
                            tr.setAttribute('data-despacho-id', String(id));
                            if (pending.has(id) && Number(r.lenguas_count || 0) > 0) {
                                tr.classList.add('row-nuevo');
                            }

                            var accionHtml = Number(r.lenguas_count || 0) > 0
                                ? '<span class="acciones-despacho">' +
                                  '<a class="btn-pdf" href="' + esc(r.pdf_url) + '" data-conformidad-action="1" data-despacho-id="' + id + '" target="_blank" rel="noopener noreferrer" aria-label="Generar documento PDF de despacho" title="Generar documento PDF">📄</a>' +
                                  '<button type="button" class="btn-pdf js-manifest-png" data-conformidad-action="1" data-despacho-id="' + id + '" data-json-url="' + esc(r.destinos_json_url) + '" aria-label="Descargar manifiesto de destinos como imagen PNG" title="Descargar manifiesto de destinos (PNG)">🔑</button>' +
                                  '</span>'
                                : '<span class="btn-pdf is-disabled" aria-disabled="true">Sin lenguas</span>';

                            var estadoHtml = '<span class="estado-chip estado-chip--despachado">Despachado</span>';
                            if (pending.has(id) && Number(r.lenguas_count || 0) > 0) {
                                estadoHtml += '<span class="chip-nuevo">Nuevo</span>';
                            }

                            tr.innerHTML =
                                '<td>' + esc(r.realizado_at_text) + '</td>' +
                                '<td class="col-empresa">' + esc(r.empresa) + '</td>' +
                                '<td>' + esc(r.conductor) + '</td>' +
                                '<td>' + esc(r.placa) + '</td>' +
                                '<td>' + String(Number(r.lenguas_count || 0)) + '</td>' +
                                '<td>' + estadoHtml + '</td>' +
                                '<td>' + esc(r.user_name) + '</td>' +
                                '<td>' + accionHtml + '</td>';
                            tbody.appendChild(tr);
                        });
                        saveSets();
                    }

                    function refresh() {
                        var u = new URL(String(url), window.location.href);
                        u.searchParams.set('_', String(Date.now()));
                        u.searchParams.set('todos', String(todos));
                        u.searchParams.set('page', String(page));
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

                    refresh();
                    window.setInterval(refresh, 7000);
                })();
            </script>
        @endif

    </body>
</html>

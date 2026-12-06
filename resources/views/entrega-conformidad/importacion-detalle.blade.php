<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <title>Importación #{{ $importacion->id }} — {{ config('app.name') }}</title>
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
                max-width: 56rem;
                margin: 0 auto 1rem;
                display: flex;
                flex-wrap: wrap;
                justify-content: space-between;
                gap: 0.75rem;
            }
            .page-bar h1 { margin: 0; font-size: 1.15rem; font-weight: 700; }
            .page-bar .sub { margin: 0.35rem 0 0; font-size: 0.82rem; opacity: 0.88; max-width: 40rem; }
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
                max-width: 56rem;
                margin: 0 auto;
                background: var(--welcome-surface);
                padding: 1.25rem 1.35rem 1.5rem;
                border-radius: 1.25rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 35%, transparent);
            }
            .muted { margin: 0 0 0.85rem; font-size: 0.85rem; color: color-mix(in srgb, var(--text) 68%, transparent); }
            .alert {
                margin: 0 0 1rem;
                padding: 0.65rem 0.85rem;
                border-radius: 0.75rem;
                font-size: 0.85rem;
                background: color-mix(in srgb, var(--brand-green) 18%, transparent);
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
            }
            .meta {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(10rem, 1fr));
                gap: 0.65rem 1rem;
                margin-bottom: 1.15rem;
                font-size: 0.85rem;
            }
            .meta dt { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.7; margin: 0 0 0.15rem; }
            .meta dd { margin: 0; font-weight: 650; }
            h2 { margin: 1.25rem 0 0.55rem; font-size: 0.95rem; }
            table.data { width: 100%; border-collapse: collapse; font-size: 0.82rem; }
            table.data th, table.data td {
                text-align: left;
                padding: 0.4rem 0.45rem;
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 18%, transparent);
            }
            table.data th { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.8; }
            .chip {
                display: inline-block;
                padding: 0.12rem 0.45rem;
                border-radius: 9999px;
                font-size: 0.68rem;
                font-weight: 750;
            }
            .chip--ok {
                background: color-mix(in srgb, var(--brand-green) 28%, transparent);
            }
            .chip--warn {
                background: color-mix(in srgb, #f0c674 28%, transparent);
            }
        </style>
    </head>
    <body>
        @include('partials.logo-institucional')
        <header class="page-bar">
            <div>
                <h1>Importación #{{ $importacion->id }}</h1>
                <p class="sub">
                    Códigos del Excel cruzados con inventario local. El logístico abre el checklist desde
                    <strong>Despacho de lenguas</strong> y solo ve los que están en inventario.
                </p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                <a class="link-menu" href="{{ route('entrega.conformidad.importar') }}">← Importar</a>
                <a class="link-menu" href="{{ route('entrega.conformidad') }}">Entrega</a>
            </div>
        </header>

        <section class="sheet">
            @if (session('import_ok'))
                <p class="alert">{{ session('import_ok') }}</p>
            @endif

            <dl class="meta">
                <div>
                    <dt>Archivo</dt>
                    <dd>{{ $importacion->archivo_original ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Placa</dt>
                    <dd>{{ $importacion->placa ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Conductor</dt>
                    <dd>{{ $importacion->conductor ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Destino</dt>
                    <dd>{{ $importacion->destino_general ?: '—' }}</dd>
                </div>
                <div>
                    <dt>Estado</dt>
                    <dd>
                        <span class="chip {{ $importacion->estado === 'cerrado' ? 'chip--ok' : 'chip--warn' }}">
                            {{ $importacion->estado }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt>Lenguas en inventario / total</dt>
                    <dd>{{ $totalLenguasEnInventario ?? $enInventario->count() }}/{{ $totalLenguas ?? ($enInventario->count() + $sinInventario->count()) }}</dd>
                </div>
            </dl>

            <p class="muted">
                @if ($importacion->estado === 'cerrado' && $importacion->despacho_id)
                    Despacho cerrado #{{ $importacion->despacho_id }}.
                    <a class="link-menu" style="display:inline-block;margin-left:0.35rem;" href="{{ route('entrega.conformidad.pdf', $importacion->despacho_id) }}" target="_blank" rel="noopener">PDF</a>
                @else
                    El rol logístico abre el checklist en Despacho → sección «Importaciones Excel».
                @endif
            </p>

            <h2>Lenguas con stock ({{ $enInventario->count() }})</h2>
            @if ($enInventario->isEmpty())
                <p class="muted">Ninguna lengua del Excel tiene fila disponible en inventario.</p>
            @else
                <table class="data">
                    <thead>
                        <tr>
                            <th>Código inventario</th>
                            <th>Original Excel</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($enInventario as $c)
                            <tr>
                                <td>{{ $c->codigo_excel }}</td>
                                <td>{{ $c->codigo_original ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            <h2>Lenguas sin stock ({{ $sinInventario->count() }})</h2>
            @if ($sinInventario->isEmpty())
                <p class="muted">Todas las lenguas del Excel estaban en inventario al importar.</p>
            @else
                <p class="muted">Estas no se muestran en el checklist del logístico.</p>
                <table class="data">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Original Excel</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sinInventario as $c)
                            <tr>
                                <td>{{ $c->codigo_excel }}</td>
                                <td>{{ $c->codigo_original ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </body>
</html>

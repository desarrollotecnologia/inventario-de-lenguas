<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <title>Importar Excel — Entrega de Conformidad — {{ config('app.name') }}</title>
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
                max-width: 44rem;
                margin: 0 auto 1rem;
                display: flex;
                flex-wrap: wrap;
                align-items: flex-start;
                justify-content: space-between;
                gap: 0.75rem;
            }
            .page-bar h1 { margin: 0; font-size: 1.15rem; font-weight: 700; }
            .page-bar .sub {
                margin: 0.35rem 0 0;
                font-size: 0.82rem;
                line-height: 1.45;
                opacity: 0.88;
                max-width: 32rem;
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
                max-width: 44rem;
                margin: 0 auto;
                background: var(--welcome-surface);
                padding: 1.25rem 1.35rem 1.5rem;
                border-radius: 1.25rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 35%, transparent);
            }
            .muted { margin: 0 0 1rem; font-size: 0.85rem; color: color-mix(in srgb, var(--text) 68%, transparent); }
            .alert {
                margin: 0 0 1rem;
                padding: 0.65rem 0.85rem;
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
            label {
                display: block;
                font-size: 0.82rem;
                font-weight: 650;
                margin-bottom: 0.35rem;
            }
            input[type="file"] {
                width: 100%;
                color: var(--text);
                font-size: 0.85rem;
            }
            .btn {
                margin-top: 1rem;
                appearance: none;
                border: 1px solid color-mix(in srgb, var(--brand-green) 55%, transparent);
                background: color-mix(in srgb, var(--brand-green) 22%, transparent);
                color: var(--text);
                font-weight: 700;
                font-size: 0.9rem;
                padding: 0.55rem 1.1rem;
                border-radius: 9999px;
                cursor: pointer;
            }
            .btn:hover { filter: brightness(1.06); }
            table.data {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.82rem;
            }
            table.data th, table.data td {
                text-align: left;
                padding: 0.45rem 0.5rem;
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 18%, transparent);
            }
            table.data th { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.04em; opacity: 0.8; }
            a.row-link { color: var(--brand-green); font-weight: 650; text-decoration: none; }
            a.row-link:hover { text-decoration: underline; }
            h2 { margin: 1.5rem 0 0.65rem; font-size: 0.98rem; }
        </style>
    </head>
    <body>
        @include('partials.logo-institucional')
        <header class="page-bar">
            <div>
                <h1>Importar Excel de despacho</h1>
                <p class="sub">
                    Suba el Excel de despacho (.xls de SIRT o .xlsx). Solo se toman los códigos; se cruzan con el
                    inventario local. El logístico verá en el checklist únicamente los que tengan stock.
                </p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                <a class="link-menu" href="{{ route('entrega.conformidad') }}">← Entrega</a>
                <a class="link-menu" href="{{ route('menu') }}">Menú</a>
            </div>
        </header>

        <section class="sheet">
            @if (session('import_ok'))
                <p class="alert alert--ok">{{ session('import_ok') }}</p>
            @endif
            @if (session('import_error'))
                <p class="alert alert--err">{{ session('import_error') }}</p>
            @endif
            @if ($errors->any())
                <p class="alert alert--err">{{ $errors->first() }}</p>
            @endif

            <p class="muted">
                Formato: .xls / .xlsx (SIRT suele bajar .xls). Solo se importan <strong>lenguas</strong>
                (<code>-1001</code> → <code>-6000</code>); colas y otros productos se ignoran.
                No se consulta SIRT para armar el alistamiento.
            </p>

            <form method="post" action="{{ route('entrega.conformidad.importar.store') }}" enctype="multipart/form-data">
                @csrf
                <label for="excel_file">Archivo Excel (.xls o .xlsx)</label>
                <input
                    id="excel_file"
                    name="excel_file"
                    type="file"
                    accept=".xls,.xlsx,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                    required
                >
                <button class="btn" type="submit">Importar y cruzar con inventario</button>
            </form>

            <h2>Importaciones pendientes</h2>
            @if ($pendientes->isEmpty())
                <p class="muted">No hay lotes pendientes de alistamiento.</p>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Placa</th>
                                <th>Conductor</th>
                                <th>En inventario</th>
                                <th>Estado</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pendientes as $p)
                                <tr>
                                    <td>{{ $p->id }}</td>
                                    <td>{{ $p->placa ?: '—' }}</td>
                                    <td>{{ $p->conductor ?: '—' }}</td>
                                    <td>{{ $p->total_en_inventario }}/{{ $p->total_codigos }}</td>
                                    <td>{{ $p->estado }}</td>
                                    <td>
                                        <a class="row-link" href="{{ route('entrega.conformidad.importacion.show', $p) }}">Ver</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </body>
</html>

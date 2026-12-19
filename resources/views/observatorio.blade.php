<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <title>Observatorio — {{ config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800|fraunces:600,700" rel="stylesheet" />
        <style>
            :root {
                --brand-rose: #f9dff8;
                --brand-green: #7ce8ad;
                --bg: #050807;
                --surface: rgba(6, 18, 14, 0.78);
                --text: #f4fffa;
                --ink: #0a1f18;
            }
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                font-family: "Instrument Sans", ui-sans-serif, system-ui, sans-serif;
                background-color: var(--bg);
                background-image:
                    radial-gradient(ellipse 120% 80% at 8% -20%, rgba(124, 232, 173, 0.22), transparent 52%),
                    radial-gradient(ellipse 90% 70% at 100% 0%, rgba(249, 223, 248, 0.16), transparent 48%),
                    linear-gradient(180deg, rgba(0, 0, 0, 0.2), transparent 28%);
                color: var(--text);
                padding: 1.25rem 1.25rem 2.5rem;
            }
            .top {
                max-width: 72rem;
                margin: 0 auto 1.35rem;
                display: flex;
                flex-wrap: wrap;
                align-items: flex-end;
                justify-content: space-between;
                gap: 1rem;
            }
            .brand {
                margin: 0;
                font-family: Fraunces, Georgia, serif;
                font-size: clamp(1.85rem, 3.2vw, 2.45rem);
                font-weight: 700;
                letter-spacing: -0.02em;
                line-height: 1.05;
            }
            .brand span {
                color: color-mix(in srgb, var(--brand-green) 80%, #fff);
            }
            .sub {
                margin: 0.4rem 0 0;
                font-size: 0.88rem;
                opacity: 0.82;
                max-width: 36rem;
                line-height: 1.45;
            }
            .live-clock {
                margin: 0.4rem 0 0;
                font-size: 0.72rem;
                font-weight: 700;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                color: color-mix(in srgb, var(--brand-rose) 85%, #fff);
            }
            .btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                padding: 0.45rem 0.95rem;
                border-radius: 9999px;
                font-size: 0.85rem;
                font-weight: 600;
                text-decoration: none;
                border: 1px solid color-mix(in srgb, var(--brand-rose) 45%, transparent);
                color: var(--brand-rose);
                background: color-mix(in srgb, var(--brand-rose) 10%, transparent);
            }
            .periodos {
                display: inline-flex;
                flex-wrap: wrap;
                gap: 0.35rem;
                padding: 0.25rem;
                border-radius: 9999px;
                border: 1px solid color-mix(in srgb, var(--brand-green) 28%, transparent);
                background: rgba(0, 0, 0, 0.28);
            }
            .periodos a {
                text-decoration: none;
                color: color-mix(in srgb, var(--text) 75%, transparent);
                font-size: 0.75rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                padding: 0.38rem 0.75rem;
                border-radius: 9999px;
            }
            .periodos a.is-on {
                color: var(--ink);
                background: linear-gradient(145deg, var(--brand-green), color-mix(in srgb, var(--brand-green) 70%, #1a5c40));
            }
            .shell {
                max-width: 72rem;
                margin: 0 auto;
                display: grid;
                gap: 0.9rem;
                grid-template-columns: repeat(12, minmax(0, 1fr));
            }
            .panel {
                background: var(--surface);
                border: 1px solid color-mix(in srgb, var(--brand-green) 30%, transparent);
                border-radius: 1.1rem;
                padding: 1rem 1.1rem 1.15rem;
                box-shadow: 0 0 0 1px color-mix(in srgb, var(--brand-rose) 6%, transparent) inset;
            }
            .pulse {
                grid-column: 1 / -1;
                display: grid;
                gap: 0.75rem;
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
            .kpi {
                padding: 0.95rem 1rem;
                border-radius: 0.9rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 26%, transparent);
                background: rgba(0, 0, 0, 0.22);
                min-height: 7.2rem;
            }
            .kpi .num {
                margin: 0;
                font-size: 1.75rem;
                font-weight: 800;
                letter-spacing: -0.02em;
                font-variant-numeric: tabular-nums;
            }
            .kpi .label {
                margin: 0.35rem 0 0;
                font-size: 0.68rem;
                font-weight: 800;
                letter-spacing: 0.07em;
                text-transform: uppercase;
                color: color-mix(in srgb, var(--brand-green) 80%, #fff);
            }
            .kpi .hint {
                margin: 0.4rem 0 0;
                font-size: 0.78rem;
                line-height: 1.4;
                opacity: 0.72;
            }
            .span-7 { grid-column: span 7; }
            .span-5 { grid-column: span 5; }
            .span-12 { grid-column: 1 / -1; }
            h2 {
                margin: 0 0 0.85rem;
                font-size: 0.72rem;
                font-weight: 800;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: color-mix(in srgb, var(--brand-rose) 88%, #fff);
            }
            .heat-list { display: flex; flex-direction: column; gap: 0.55rem; }
            .heat-row {
                display: grid;
                grid-template-columns: minmax(7rem, 11rem) 1fr auto;
                gap: 0.65rem;
                align-items: center;
                width: 100%;
                text-align: left;
                font: inherit;
                color: inherit;
                background: transparent;
                border: 0;
                padding: 0.2rem 0.15rem;
                border-radius: 0.45rem;
                cursor: pointer;
                text-decoration: none;
            }
            .heat-row:hover,
            .heat-row.is-on {
                background: color-mix(in srgb, var(--brand-green) 10%, transparent);
            }
            .heat-row span.name {
                font-size: 0.82rem;
                font-weight: 600;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .heat-track {
                height: 0.55rem;
                border-radius: 9999px;
                background: rgba(255, 255, 255, 0.08);
                overflow: hidden;
            }
            .heat-fill {
                height: 100%;
                width: 0;
                border-radius: inherit;
                background: linear-gradient(90deg, var(--brand-green), color-mix(in srgb, var(--brand-rose) 55%, var(--brand-green)));
                transition: width 0.7s cubic-bezier(0.22, 1, 0.36, 1);
            }
            .heat-row strong {
                font-size: 0.82rem;
                font-variant-numeric: tabular-nums;
                min-width: 2rem;
                text-align: right;
            }
            .rank-list { display: flex; flex-direction: column; gap: 0.65rem; }
            .rank-item {
                display: grid;
                grid-template-columns: 1.6rem 1fr auto;
                gap: 0.55rem;
                align-items: center;
                text-decoration: none;
                color: inherit;
                padding: 0.2rem 0.15rem;
                border-radius: 0.45rem;
            }
            a.rank-item:hover {
                background: color-mix(in srgb, var(--brand-green) 10%, transparent);
            }
            .rank-item .pos {
                font-size: 0.72rem;
                font-weight: 800;
                opacity: 0.55;
            }
            .rank-item .who strong {
                display: block;
                font-size: 0.88rem;
            }
            .rank-item .who span {
                font-size: 0.72rem;
                opacity: 0.65;
            }
            .rank-bar {
                grid-column: 2 / -1;
                height: 0.35rem;
                border-radius: 9999px;
                background: rgba(255, 255, 255, 0.08);
                overflow: hidden;
            }
            .rank-bar > i {
                display: block;
                height: 100%;
                width: 0;
                background: color-mix(in srgb, var(--brand-rose) 70%, #fff);
                transition: width 0.7s cubic-bezier(0.22, 1, 0.36, 1);
            }
            .feed {
                list-style: none;
                margin: 0;
                padding: 0;
                display: flex;
                flex-direction: column;
                gap: 0.55rem;
                max-height: 28rem;
                overflow: auto;
            }
            .feed li {
                display: grid;
                grid-template-columns: auto 1fr auto;
                gap: 0.7rem;
                align-items: start;
                padding: 0.65rem 0.7rem;
                border-radius: 0.7rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 18%, transparent);
                background: rgba(0, 0, 0, 0.2);
            }
            .dot {
                width: 0.55rem;
                height: 0.55rem;
                margin-top: 0.35rem;
                border-radius: 50%;
                background: var(--brand-green);
                box-shadow: 0 0 0 4px color-mix(in srgb, var(--brand-green) 18%, transparent);
            }
            .feed .t {
                margin: 0;
                font-size: 0.86rem;
                font-weight: 700;
            }
            .feed .t a {
                color: inherit;
                text-decoration: none;
            }
            .feed .t a:hover { text-decoration: underline; }
            .feed li.is-refresh .dot {
                background: color-mix(in srgb, var(--brand-rose) 80%, #fff);
                box-shadow: 0 0 0 4px color-mix(in srgb, var(--brand-rose) 18%, transparent);
            }
            .tag-refresh {
                display: inline-block;
                margin-left: 0.35rem;
                padding: 0.08rem 0.4rem;
                border-radius: 9999px;
                font-size: 0.62rem;
                font-weight: 800;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: var(--ink);
                background: color-mix(in srgb, var(--brand-rose) 78%, #fff);
            }
            .feed .d {
                margin: 0.2rem 0 0;
                font-size: 0.76rem;
                opacity: 0.7;
                line-height: 1.4;
            }
            .feed time {
                font-size: 0.72rem;
                font-weight: 700;
                opacity: 0.65;
                white-space: nowrap;
            }
            .empty {
                margin: 0;
                font-size: 0.86rem;
                opacity: 0.7;
            }
            .clear-mod {
                display: inline-flex;
                margin: 0 0 0.75rem;
                font-size: 0.75rem;
                font-weight: 700;
                color: var(--brand-rose);
                text-decoration: none;
            }
            .presence-meta {
                display: flex;
                flex-wrap: wrap;
                gap: 0.55rem 1rem;
                align-items: baseline;
                margin: -0.35rem 0 0.85rem;
                font-size: 0.76rem;
                opacity: 0.78;
            }
            .presence-meta strong { font-variant-numeric: tabular-nums; }
            .presence-table-wrap { overflow: auto; }
            .presence-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.82rem;
            }
            .presence-table th {
                text-align: left;
                font-size: 0.64rem;
                font-weight: 800;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                opacity: 0.62;
                padding: 0.35rem 0.5rem 0.55rem;
                white-space: nowrap;
            }
            .presence-table td {
                padding: 0.55rem 0.5rem;
                border-top: 1px solid color-mix(in srgb, var(--brand-green) 16%, transparent);
                vertical-align: top;
            }
            .presence-table a.who-link {
                color: inherit;
                text-decoration: none;
                font-weight: 700;
            }
            .presence-table a.who-link:hover { text-decoration: underline; }
            .presence-table .muted {
                display: block;
                margin-top: 0.12rem;
                font-size: 0.72rem;
                opacity: 0.68;
            }
            .pill {
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
                padding: 0.16rem 0.5rem;
                border-radius: 9999px;
                font-size: 0.68rem;
                font-weight: 800;
                letter-spacing: 0.03em;
                text-transform: uppercase;
                white-space: nowrap;
            }
            .pill::before {
                content: "";
                width: 0.42rem;
                height: 0.42rem;
                border-radius: 50%;
                background: currentColor;
            }
            .pill--on {
                color: var(--ink);
                background: var(--brand-green);
            }
            .pill--idle {
                color: color-mix(in srgb, var(--brand-rose) 90%, #fff);
                border: 1px solid color-mix(in srgb, var(--brand-rose) 40%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 10%, transparent);
            }
            .filters {
                display: flex;
                flex-wrap: wrap;
                gap: 0.55rem;
                align-items: flex-end;
                margin: 0 0 0.9rem;
            }
            .filters label {
                display: flex;
                flex-direction: column;
                gap: 0.28rem;
                font-size: 0.64rem;
                font-weight: 800;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                opacity: 0.78;
            }
            .filters select,
            .filters button,
            .filters .check {
                font: inherit;
                color: var(--text);
            }
            .filters select {
                min-width: 10.5rem;
                padding: 0.42rem 0.6rem;
                border-radius: 0.65rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 30%, transparent);
                background: rgba(0, 0, 0, 0.32);
            }
            .filters button {
                padding: 0.45rem 0.9rem;
                border-radius: 9999px;
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
                background: color-mix(in srgb, var(--brand-green) 16%, transparent);
                color: var(--text);
                font-size: 0.78rem;
                font-weight: 700;
                cursor: pointer;
            }
            .filters .check {
                flex-direction: row;
                align-items: center;
                gap: 0.4rem;
                text-transform: none;
                letter-spacing: 0;
                font-size: 0.78rem;
                font-weight: 600;
                opacity: 0.9;
                padding-bottom: 0.35rem;
            }
            .ficha-grid {
                display: grid;
                gap: 0.85rem;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                margin-bottom: 0.95rem;
            }
            .ficha-grid .mini {
                padding: 0.7rem 0.8rem;
                border-radius: 0.75rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 22%, transparent);
                background: rgba(0, 0, 0, 0.2);
            }
            .ficha-grid .mini strong {
                display: block;
                font-size: 1.15rem;
                font-variant-numeric: tabular-nums;
            }
            .ficha-grid .mini span {
                display: block;
                margin-top: 0.25rem;
                font-size: 0.66rem;
                font-weight: 800;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                opacity: 0.7;
            }
            .ficha-mods {
                display: flex;
                flex-wrap: wrap;
                gap: 0.4rem;
                margin: 0 0 0.9rem;
            }
            .ficha-mods span {
                padding: 0.22rem 0.55rem;
                border-radius: 9999px;
                font-size: 0.74rem;
                font-weight: 600;
                border: 1px solid color-mix(in srgb, var(--brand-green) 28%, transparent);
                background: rgba(0, 0, 0, 0.22);
            }
            .trail {
                list-style: none;
                margin: 0;
                padding: 0;
                display: flex;
                flex-direction: column;
                gap: 0.4rem;
                max-height: 16rem;
                overflow: auto;
            }
            .trail li {
                display: grid;
                grid-template-columns: 4.4rem 1fr auto;
                gap: 0.6rem;
                font-size: 0.8rem;
                padding: 0.4rem 0.15rem;
                border-top: 1px solid color-mix(in srgb, var(--brand-green) 14%, transparent);
            }
            .trail .mod { font-weight: 700; }
            .trail .ruta { opacity: 0.68; font-size: 0.74rem; }
            .charts-row {
                grid-column: 1 / -1;
                display: grid;
                gap: 0.9rem;
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .chart-panel h2 { margin-bottom: 0.35rem; }
            .chart-meta {
                margin: 0 0 0.85rem;
                font-size: 0.76rem;
                opacity: 0.7;
            }
            .time-chart {
                --chart-line: color-mix(in srgb, var(--brand-green) 14%, transparent);
                position: relative;
                display: flex;
                align-items: flex-end;
                gap: 0;
                min-height: 12.5rem;
                height: 12.5rem;
                padding: 0.35rem 0.35rem 0;
                overflow-x: auto;
                border-radius: 0.85rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 22%, transparent);
                background:
                    linear-gradient(180deg, rgba(124, 232, 173, 0.05), transparent 42%),
                    rgba(0, 0, 0, 0.28);
            }
            .time-chart::before {
                content: "";
                position: absolute;
                inset: 1.55rem 0.55rem 2.15rem;
                pointer-events: none;
                background-image:
                    linear-gradient(to top, var(--chart-line) 1px, transparent 1px);
                background-size: 100% 25%;
                background-position: bottom;
                opacity: 0.9;
            }
            .time-chart--users {
                --chart-line: color-mix(in srgb, var(--brand-rose) 16%, transparent);
                background:
                    linear-gradient(180deg, rgba(249, 223, 248, 0.06), transparent 42%),
                    rgba(0, 0, 0, 0.28);
            }
            .time-col {
                position: relative;
                z-index: 1;
                flex: 1 1 0;
                min-width: 1.2rem;
                max-width: 2.6rem;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: flex-end;
                gap: 0.35rem;
                height: 100%;
                padding: 0 0.05rem;
            }
            .time-val {
                font-size: 0.6rem;
                font-weight: 800;
                font-variant-numeric: tabular-nums;
                letter-spacing: 0.01em;
                opacity: 0;
                min-height: 0.85rem;
                color: color-mix(in srgb, var(--text) 88%, transparent);
                transition: opacity 0.2s ease;
            }
            .time-col.has-value .time-val,
            .time-col:hover .time-val,
            .time-col.is-peak .time-val {
                opacity: 0.9;
            }
            .time-col.is-peak .time-val {
                color: var(--brand-green);
                opacity: 1;
            }
            .time-chart--users .time-col.is-peak .time-val,
            .time-chart--users .time-col.has-value .time-val {
                color: color-mix(in srgb, var(--brand-rose) 90%, #fff);
            }
            .time-bar-wrap {
                flex: 1 1 auto;
                width: 100%;
                display: flex;
                align-items: flex-end;
                justify-content: center;
                min-height: 0;
            }
            .time-stem {
                position: relative;
                width: 2px;
                height: 0;
                border-radius: 9999px;
                background: linear-gradient(
                    180deg,
                    color-mix(in srgb, var(--brand-green) 95%, #fff),
                    color-mix(in srgb, var(--brand-green) 28%, transparent)
                );
                transition: height 0.75s cubic-bezier(0.22, 1, 0.36, 1);
            }
            .time-stem--users {
                background: linear-gradient(
                    180deg,
                    color-mix(in srgb, var(--brand-rose) 95%, #fff),
                    color-mix(in srgb, var(--brand-rose) 28%, transparent)
                );
            }
            .time-dot {
                position: absolute;
                top: 0;
                left: 50%;
                width: 0.55rem;
                height: 0.55rem;
                border-radius: 50%;
                transform: translate(-50%, -50%);
                background: var(--brand-green);
                box-shadow:
                    0 0 0 3px color-mix(in srgb, var(--brand-green) 18%, transparent),
                    0 4px 12px rgba(0, 0, 0, 0.35);
            }
            .time-stem--users .time-dot {
                background: var(--brand-rose);
                box-shadow:
                    0 0 0 3px color-mix(in srgb, var(--brand-rose) 20%, transparent),
                    0 4px 12px rgba(0, 0, 0, 0.35);
            }
            .time-col.is-zero .time-stem {
                opacity: 0.28;
            }
            .time-col.is-zero .time-dot {
                width: 0.35rem;
                height: 0.35rem;
                opacity: 0.55;
                box-shadow: none;
            }
            .time-col.is-peak .time-dot {
                width: 0.72rem;
                height: 0.72rem;
                background: #fff;
                box-shadow:
                    0 0 0 3px var(--brand-green),
                    0 0 18px color-mix(in srgb, var(--brand-green) 55%, transparent);
            }
            .time-chart--users .time-col.is-peak .time-dot {
                box-shadow:
                    0 0 0 3px var(--brand-rose),
                    0 0 18px color-mix(in srgb, var(--brand-rose) 55%, transparent);
            }
            .time-label {
                font-size: 0.56rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                opacity: 0.48;
                white-space: nowrap;
                height: 1.1rem;
                line-height: 1.1rem;
            }
            .time-col.has-value .time-label,
            .time-col.is-peak .time-label {
                opacity: 0.82;
            }
            .time-col.is-peak .time-label {
                color: var(--brand-green);
            }
            .time-chart--users .time-col.is-peak .time-label {
                color: var(--brand-rose);
            }
            @media (max-width: 980px) {
                .pulse { grid-template-columns: repeat(2, minmax(0, 1fr)); }
                .span-7, .span-5 { grid-column: 1 / -1; }
                .charts-row { grid-template-columns: 1fr; }
                .ficha-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            }
            @media (max-width: 560px) {
                .pulse { grid-template-columns: 1fr; }
                .heat-row { grid-template-columns: 1fr auto; }
                .heat-track { grid-column: 1 / -1; }
                .time-col { min-width: 1rem; }
                .time-val { font-size: 0.54rem; }
                .ficha-grid { grid-template-columns: 1fr; }
                .trail li { grid-template-columns: 1fr; }
                .filters select { min-width: 100%; }
                .presence-table,
                .presence-table tbody,
                .presence-table tr,
                .presence-table td {
                    display: block;
                    width: 100%;
                }
                .presence-table thead { display: none; }
                .presence-table tr {
                    padding: 0.7rem 0;
                    border-top: 1px solid color-mix(in srgb, var(--brand-green) 16%, transparent);
                }
                .presence-table td {
                    border: 0;
                    padding: 0.12rem 0;
                }
            }
            @media (prefers-reduced-motion: reduce) {
                .heat-fill, .rank-bar > i, .time-stem { transition: none; }
            }
        </style>
    </head>
    <body>
        @php
            $obsQs = array_filter([
                'periodo' => $periodo,
                'modulo' => $filtroModulo !== '' ? $filtroModulo : null,
                'usuario' => $filtroUsuario > 0 ? $filtroUsuario : null,
                'rol' => $filtroRol !== '' ? $filtroRol : null,
                'refrescos' => $verRefrescos ? 1 : null,
            ], static fn ($v) => $v !== null && $v !== '');
            $obsUrl = static function (array $extra = []) use ($obsQs): string {
                return route('observatorio', array_filter(array_merge($obsQs, $extra), static fn ($v) => $v !== null && $v !== ''));
            };
        @endphp
        @include('partials.logo-institucional')
        <header class="top">
            <div>
                <h1 class="brand">Observa<span>torio</span></h1>
                <p class="sub">
                    Usabilidad del sistema · {{ $periodoEtiqueta }}. Quién está conectado, a qué módulo entra y con qué frecuencia.
                </p>
                <p class="live-clock" id="obs-clock" aria-live="polite"></p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:0.65rem;align-items:center">
                <nav class="periodos" aria-label="Periodo">
                    <a href="{{ $obsUrl(['periodo' => 'hoy']) }}" @class(['is-on' => $periodo === 'hoy'])>Hoy</a>
                    <a href="{{ $obsUrl(['periodo' => '7d']) }}" @class(['is-on' => $periodo === '7d'])>7 días</a>
                    <a href="{{ $obsUrl(['periodo' => 'mes']) }}" @class(['is-on' => $periodo === 'mes'])>Mes</a>
                </nav>
                <a class="btn" href="{{ route('menu') }}">← Menú</a>
            </div>
        </header>

        <div class="shell">
            <div class="pulse">
                <article class="kpi">
                    <p class="num" id="kpi-en-linea">{{ number_format($enLineaAhora) }}</p>
                    <p class="label">En línea ahora</p>
                    <p class="hint">Actividad en los últimos 5 minutos. <span id="kpi-sesiones">{{ number_format($sesionesAbiertas) }}</span> con sesión abierta.</p>
                </article>
                <article class="kpi">
                    <p class="num">{{ number_format($modulosTocados) }}</p>
                    <p class="label">Módulos tocados</p>
                    <p class="hint">Distintos módulos visitados en el periodo.</p>
                </article>
                <article class="kpi">
                    <p class="num">{{ number_format($usuariosDistintos) }}</p>
                    <p class="label">Usuarios distintos</p>
                    <p class="hint">{{ number_format($totalEntradas) }} visita(s) reales. {{ number_format($activosRecientes) }} activo(s) en 30 min.</p>
                </article>
                <article class="kpi">
                    <p class="num">{{ number_format($topModuloTotal) }}</p>
                    <p class="label">Más frecuente</p>
                    <p class="hint">{{ $topModuloNombre }}. {{ number_format($totalRefrescos) }} refresco(s) automático(s) aparte.</p>
                </article>
            </div>

            <article class="panel span-12">
                <h2>Conectados ahora</h2>
                <p class="presence-meta">
                    En línea = última actividad hace menos de 5 min.
                    Inactivo = sesión abierta sin movimiento reciente (hasta {{ (int) config('session.lifetime', 120) }} min).
                    <span id="presence-updated"></span>
                </p>
                <div class="presence-table-wrap">
                    <table class="presence-table" id="presence-table">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Estado</th>
                                <th>Último módulo</th>
                                <th>IP</th>
                                <th>Equipo</th>
                                <th>Actividad</th>
                            </tr>
                        </thead>
                        <tbody id="presence-body">
                            @forelse ($conectados as $c)
                                <tr>
                                    <td>
                                        <a class="who-link" href="{{ $obsUrl(['usuario' => $c['user_id']]) }}">{{ $c['nombre'] }}</a>
                                        <span class="muted">{{ $c['role_label'] }}@if ($c['username'] !== '') · {{ '@'.$c['username'] }}@endif</span>
                                    </td>
                                    <td>
                                        <span class="pill {{ $c['estado'] === 'en_linea' ? 'pill--on' : 'pill--idle' }}">{{ $c['estado_label'] }}</span>
                                    </td>
                                    <td>
                                        {{ $c['modulo'] }}
                                        @if ($c['ruta'] !== '')
                                            <span class="muted">{{ $c['ruta'] }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $c['ip'] }}</td>
                                    <td>
                                        {{ $c['equipo'] }}
                                        @if ($c['sesiones'] > 1)
                                            <span class="muted">{{ $c['sesiones'] }} sesiones</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $c['hace'] }}
                                        <span class="muted">{{ $c['ultima_actividad'] }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6"><p class="empty">Nadie tiene una sesión abierta en este momento.</p></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            @if (is_array($ficha))
                <article class="panel span-12" id="ficha-usuario">
                    <h2>Recorrido de hoy · {{ $ficha['nombre'] }}</h2>
                    <a class="clear-mod" href="{{ $obsUrl(['usuario' => null]) }}">Cerrar ficha</a>
                    <div class="ficha-grid">
                        <div class="mini">
                            <strong>{{ number_format($ficha['visitas_hoy']) }}</strong>
                            <span>Visitas de hoy</span>
                        </div>
                        <div class="mini">
                            <strong>{{ $ficha['primera_visita'] }}</strong>
                            <span>Primera visita</span>
                        </div>
                        <div class="mini">
                            <strong>{{ $ficha['ultima_visita'] }}</strong>
                            <span>Última visita</span>
                        </div>
                        <div class="mini">
                            <strong>{{ number_format($ficha['refrescos_hoy']) }}</strong>
                            <span>Refrescos automáticos</span>
                        </div>
                    </div>
                    <p class="presence-meta" style="margin-top:0">
                        {{ $ficha['role_label'] }}
                        @if ($ficha['username'] !== '')
                            · {{ '@'.$ficha['username'] }}
                        @endif
                        · {{ $ficha['activo'] ? 'Usuario activo' : 'Usuario inactivo' }}
                    </p>
                    @if ($ficha['modulos'] !== [])
                        <div class="ficha-mods">
                            @foreach ($ficha['modulos'] as $mod)
                                <span>{{ $mod['nombre'] }} · {{ number_format($mod['total']) }}</span>
                            @endforeach
                        </div>
                    @endif
                    @if ($ficha['recorrido'] === [])
                        <p class="empty">Hoy no hay visitas reales de este usuario.</p>
                    @else
                        <ul class="trail">
                            @foreach ($ficha['recorrido'] as $paso)
                                <li>
                                    <time>{{ $paso['hora'] }}</time>
                                    <div>
                                        <div class="mod">{{ $paso['modulo'] }}</div>
                                        @if ($paso['ruta'] !== '')
                                            <div class="ruta">{{ $paso['ruta'] }}</div>
                                        @endif
                                    </div>
                                    <span class="ruta">{{ $paso['ip'] !== '' ? $paso['ip'] : '—' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @elseif ($filtroUsuario > 0)
                <article class="panel span-12">
                    <h2>Recorrido de hoy</h2>
                    <p class="empty">No se encontró ese usuario.</p>
                    <a class="clear-mod" href="{{ $obsUrl(['usuario' => null]) }}">Quitar filtro de usuario</a>
                </article>
            @endif

            <div class="charts-row">
                <article class="panel chart-panel">
                    <h2>Usabilidad en el tiempo · entradas</h2>
                    <p class="chart-meta">
                        @if ($serieGranularidad === 'hora')
                            Accesos por hora · pico {{ $picoEtiqueta }} ({{ number_format($picoEntradas) }})
                        @else
                            Accesos por día · pico {{ $picoEtiqueta }} ({{ number_format($picoEntradas) }})
                        @endif
                        @if ($filtroModulo !== '')
                            · {{ $nombresModulo[$filtroModulo] ?? $filtroModulo }}
                        @endif
                    </p>
                    @if ($picoEntradas === 0)
                        <p class="empty">Sin actividad en este periodo para graficar.</p>
                    @else
                        <div class="time-chart" role="img" aria-label="Gráfico de entradas en el tiempo">
                            @foreach ($serieTemporal as $punto)
                                @php
                                    $h = (int) round(($punto['entradas'] / $maxSerieEntradas) * 100);
                                    $esPico = $punto['etiqueta'] === $picoEtiqueta && $punto['entradas'] === $picoEntradas && $picoEntradas > 0;
                                    $tieneValor = $punto['entradas'] > 0;
                                @endphp
                                <div
                                    class="time-col {{ $esPico ? 'is-peak' : '' }} {{ $tieneValor ? 'has-value' : 'is-zero' }}"
                                    title="{{ $punto['etiqueta'] }}: {{ $punto['entradas'] }} entrada(s)"
                                >
                                    <span class="time-val">{{ $tieneValor ? $punto['entradas'] : '' }}</span>
                                    <div class="time-bar-wrap">
                                        <div class="time-stem js-bar-h" data-height="{{ max($tieneValor ? 10 : 3, $h) }}">
                                            <i class="time-dot" aria-hidden="true"></i>
                                        </div>
                                    </div>
                                    <span class="time-label">{{ $punto['etiqueta'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>
                <article class="panel chart-panel">
                    <h2>Usabilidad en el tiempo · usuarios</h2>
                    <p class="chart-meta">
                        Usuarios distintos
                        {{ $serieGranularidad === 'hora' ? 'por hora' : 'por día' }}
                        en el mismo periodo.
                    </p>
                    @if (collect($serieTemporal)->sum('usuarios') === 0)
                        <p class="empty">Sin usuarios activos en la serie temporal.</p>
                    @else
                        <div class="time-chart time-chart--users" role="img" aria-label="Gráfico de usuarios distintos en el tiempo">
                            @foreach ($serieTemporal as $punto)
                                @php
                                    $h = (int) round(($punto['usuarios'] / $maxSerieUsuarios) * 100);
                                    $tieneValor = $punto['usuarios'] > 0;
                                    $esPicoUsuarios = $tieneValor && $punto['usuarios'] === $maxSerieUsuarios;
                                @endphp
                                <div
                                    class="time-col {{ $esPicoUsuarios ? 'is-peak' : '' }} {{ $tieneValor ? 'has-value' : 'is-zero' }}"
                                    title="{{ $punto['etiqueta'] }}: {{ $punto['usuarios'] }} usuario(s)"
                                >
                                    <span class="time-val">{{ $tieneValor ? $punto['usuarios'] : '' }}</span>
                                    <div class="time-bar-wrap">
                                        <div class="time-stem time-stem--users js-bar-h" data-height="{{ max($tieneValor ? 10 : 3, $h) }}">
                                            <i class="time-dot" aria-hidden="true"></i>
                                        </div>
                                    </div>
                                    <span class="time-label">{{ $punto['etiqueta'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </article>
            </div>

            <article class="panel span-7">
                <h2>Mapa de calor · módulos</h2>
                @if ($filtroModulo !== '')
                    <a class="clear-mod" href="{{ $obsUrl(['modulo' => null]) }}">Quitar filtro · {{ $nombresModulo[$filtroModulo] ?? $filtroModulo }}</a>
                @endif
                @if ($heatmap === [])
                    <p class="empty">Aún no hay visitas reales en este periodo. Navegue por el sistema para generar pulso.</p>
                @else
                    <div class="heat-list">
                        @foreach ($heatmap as $item)
                            <a
                                class="heat-row {{ $filtroModulo === $item['clave'] ? 'is-on' : '' }}"
                                href="{{ $obsUrl(['modulo' => $item['clave']]) }}"
                                title="Filtrar actividad: {{ $item['nombre'] }}"
                            >
                                <span class="name">{{ $item['nombre'] }}</span>
                                <div class="heat-track">
                                    <div
                                        class="heat-fill js-width"
                                        data-width="{{ (int) round(($item['total'] / $maxHeat) * 100) }}"
                                    ></div>
                                </div>
                                <strong>{{ number_format($item['total']) }}</strong>
                            </a>
                        @endforeach
                    </div>
                @endif
            </article>

            <article class="panel span-5">
                <h2>Top usuarios</h2>
                <p class="chart-meta">Clic en el nombre para ver el recorrido de hoy. Solo cuenta visitas reales.</p>
                @if ($ranking === [])
                    <p class="empty">Sin ranking todavía.</p>
                @else
                    <div class="rank-list">
                        @foreach ($ranking as $i => $u)
                            <a class="rank-item" href="{{ $obsUrl(['usuario' => $u['user_id']]) }}">
                                <span class="pos">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <div class="who">
                                    <strong>{{ $u['nombre'] }}</strong>
                                    <span>{{ $u['role_label'] }} · {{ number_format($u['total']) }} visita(s)</span>
                                </div>
                                <div class="rank-bar" aria-hidden="true">
                                    <i class="js-width" data-width="{{ (int) round(($u['total'] / $maxRank) * 100) }}"></i>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </article>

            <article class="panel span-12">
                <h2>
                    Actividad reciente
                    @if ($filtroModulo !== '')
                        · {{ $nombresModulo[$filtroModulo] ?? $filtroModulo }}
                    @endif
                </h2>
                <form class="filters" method="get" action="{{ route('observatorio') }}" id="obs-filters">
                    <input type="hidden" name="periodo" value="{{ $periodo }}">
                    @if ($filtroModulo !== '')
                        <input type="hidden" name="modulo" value="{{ $filtroModulo }}">
                    @endif
                    <label>
                        Usuario
                        <select name="usuario">
                            <option value="">Todos</option>
                            @foreach ($usuariosFiltro as $uf)
                                <option value="{{ $uf['id'] }}" @selected($filtroUsuario === $uf['id'])>{{ $uf['nombre'] }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>
                        Rol
                        <select name="rol">
                            <option value="">Todos</option>
                            @foreach ($rolesAsignables as $claveRol => $etiquetaRol)
                                <option value="{{ $claveRol }}" @selected($filtroRol === $claveRol)>{{ $etiquetaRol }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="check">
                        <input type="checkbox" name="refrescos" value="1" @checked($verRefrescos)>
                        Incluir refrescos automáticos
                    </label>
                    <button type="submit">Filtrar</button>
                    @if ($filtroUsuario > 0 || $filtroRol !== '' || $verRefrescos)
                        <a class="clear-mod" href="{{ $obsUrl(['usuario' => null, 'rol' => null, 'refrescos' => null]) }}" style="margin:0 0 0.35rem">Limpiar filtros</a>
                    @endif
                </form>
                @if ($feed->isEmpty())
                    <p class="empty">No hay entradas para mostrar.</p>
                @else
                    <ul class="feed">
                        @foreach ($feed as $row)
                            <li @class(['is-refresh' => $row['es_refresco']])>
                                <span class="dot" aria-hidden="true"></span>
                                <div>
                                    <p class="t">
                                        <a href="{{ $obsUrl(['usuario' => $row['user_id']]) }}">{{ $row['usuario'] }}</a>
                                        · {{ $row['modulo'] }}
                                        @if ($row['es_refresco'])
                                            <span class="tag-refresh">Refresco</span>
                                        @endif
                                    </p>
                                    <p class="d">
                                        {{ $row['role_label'] }}
                                        @if (! empty($row['username']))
                                            · {{ '@'.$row['username'] }}
                                        @endif
                                        @if (! empty($row['ruta']))
                                            · {{ $row['ruta'] }}
                                        @endif
                                        @if (! empty($row['ip']))
                                            · {{ $row['ip'] }}
                                        @endif
                                    </p>
                                </div>
                                <time datetime="{{ $row['fecha_key'] }}">{{ $row['hora'] }}</time>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </article>
        </div>

        @include('partials.credito-desarrollador')

        <script>
            (function () {
                var clock = document.getElementById('obs-clock');
                function tick() {
                    if (!clock) return;
                    var d = new Date();
                    var pad = function (n) { return n < 10 ? '0' + n : '' + n; };
                    clock.textContent =
                        'En vivo · ' +
                        pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear() +
                        ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
                }
                tick();
                setInterval(tick, 1000);

                var presenceBody = document.getElementById('presence-body');
                var presenceUpdated = document.getElementById('presence-updated');
                var kpiEnLinea = document.getElementById('kpi-en-linea');
                var kpiSesiones = document.getElementById('kpi-sesiones');
                var conectadosUrl = @json($conectadosUrl);
                var fichaBase = @json($obsUrl(['usuario' => '__ID__']));

                function esc(value) {
                    return String(value == null ? '' : value)
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;');
                }

                function fichaHref(userId) {
                    return String(fichaBase).replace('__ID__', String(userId));
                }

                function renderPresence(payload) {
                    if (!presenceBody || !payload) return;
                    var rows = Array.isArray(payload.usuarios) ? payload.usuarios : [];
                    if (kpiEnLinea) kpiEnLinea.textContent = String(payload.en_linea || 0);
                    if (kpiSesiones) kpiSesiones.textContent = String(payload.sesiones_abiertas || 0);
                    if (presenceUpdated && payload.actualizado) {
                        presenceUpdated.textContent = 'Actualizado ' + payload.actualizado + '.';
                    }
                    if (rows.length === 0) {
                        presenceBody.innerHTML = '<tr><td colspan="6"><p class="empty">Nadie tiene una sesión abierta en este momento.</p></td></tr>';
                        return;
                    }
                    presenceBody.innerHTML = rows.map(function (c) {
                        var pill = c.estado === 'en_linea' ? 'pill--on' : 'pill--idle';
                        var userMeta = esc(c.role_label || '');
                        if (c.username) userMeta += ' · @' + esc(c.username);
                        var modulo = esc(c.modulo || '—');
                        if (c.ruta) modulo += '<span class="muted">' + esc(c.ruta) + '</span>';
                        var equipo = esc(c.equipo || '—');
                        if ((c.sesiones || 0) > 1) equipo += '<span class="muted">' + esc(c.sesiones) + ' sesiones</span>';
                        return '<tr>' +
                            '<td><a class="who-link" href="' + esc(fichaHref(c.user_id)) + '">' + esc(c.nombre) + '</a><span class="muted">' + userMeta + '</span></td>' +
                            '<td><span class="pill ' + pill + '">' + esc(c.estado_label || '') + '</span></td>' +
                            '<td>' + modulo + '</td>' +
                            '<td>' + esc(c.ip || '—') + '</td>' +
                            '<td>' + equipo + '</td>' +
                            '<td>' + esc(c.hace || '') + '<span class="muted">' + esc(c.ultima_actividad || '') + '</span></td>' +
                            '</tr>';
                    }).join('');
                }

                function refreshPresence() {
                    if (!conectadosUrl) return;
                    fetch(conectadosUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function (res) { return res.ok ? res.json() : null; })
                        .then(renderPresence)
                        .catch(function () {});
                }
                refreshPresence();
                setInterval(refreshPresence, 15000);

                var filters = document.getElementById('obs-filters');
                if (filters) {
                    filters.addEventListener('submit', function () {
                        filters.querySelectorAll('select').forEach(function (sel) {
                            if (!sel.value) sel.disabled = true;
                        });
                    });
                }

                var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                setTimeout(function () {
                    document.querySelectorAll('.js-width').forEach(function (el) {
                        el.style.width = (el.getAttribute('data-width') || '0') + '%';
                    });
                    document.querySelectorAll('.js-bar-h').forEach(function (el) {
                        el.style.height = (el.getAttribute('data-height') || '2') + '%';
                    });
                }, reduce ? 0 : 40);
            })();
        </script>
    </body>
</html>

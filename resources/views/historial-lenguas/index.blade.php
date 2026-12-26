<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.favicon')
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Historial del producto — {{ config('app.name') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700,800" rel="stylesheet" />
        <style>
            :root {
                --brand-rose: #f9dff8;
                --brand-green: #7ce8ad;
                --welcome-base: #050807;
                --welcome-surface: rgba(6, 18, 14, 0.78);
                --text: #f4fffa;
                --cava-ok: #7ce8ad;
                --cava-warn: #ffc56e;
                --cava-danger: #ff8f8f;
                --cava-dev: #a78bfa;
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
                text-shadow:
                    0 0 28px color-mix(in srgb, var(--brand-green) 35%, transparent),
                    0 2px 8px rgba(0, 0, 0, 0.45);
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
                box-shadow:
                    0 0 0 1px color-mix(in srgb, var(--brand-rose) 12%, transparent) inset,
                    0 24px 56px rgba(0, 0, 0, 0.45);
                backdrop-filter: blur(16px);
            }
            .search {
                position: relative;
                margin: 0 0 1.25rem;
            }
            .search label {
                display: block;
                font-size: 0.78rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                opacity: 0.8;
                margin-bottom: 0.45rem;
            }
            .search-row {
                display: flex;
                gap: 0.55rem;
                flex-wrap: wrap;
            }
            .search input[type="search"] {
                flex: 1 1 16rem;
                min-width: 0;
                font: inherit;
                font-size: 1.05rem;
                padding: 0.75rem 0.95rem;
                border-radius: 0.75rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
                background: rgba(0, 0, 0, 0.28);
                color: var(--text);
            }
            .search input:focus {
                outline: 2px solid color-mix(in srgb, var(--brand-green) 55%, transparent);
                outline-offset: 1px;
            }
            .search button {
                font: inherit;
                font-weight: 700;
                padding: 0.75rem 1.15rem;
                border-radius: 0.75rem;
                border: none;
                cursor: pointer;
                background: linear-gradient(135deg, var(--brand-green), color-mix(in srgb, var(--brand-green) 60%, #1a5c40));
                color: #042015;
            }
            .suggest {
                list-style: none;
                margin: 0.35rem 0 0;
                padding: 0.25rem 0;
                position: absolute;
                left: 0;
                right: 0;
                z-index: 5;
                background: #0a1712;
                border: 1px solid color-mix(in srgb, var(--brand-green) 35%, transparent);
                border-radius: 0.65rem;
                max-height: 14rem;
                overflow: auto;
                display: none;
            }
            .suggest.is-open { display: block; }
            .suggest button {
                display: flex;
                width: 100%;
                justify-content: space-between;
                gap: 0.75rem;
                text-align: left;
                font: inherit;
                padding: 0.55rem 0.85rem;
                border: none;
                background: transparent;
                color: var(--text);
                cursor: pointer;
            }
            .suggest button:hover { background: color-mix(in srgb, var(--brand-green) 14%, transparent); }
            .suggest .st { opacity: 0.7; font-size: 0.8rem; }
            .muted { margin: 0; font-size: 0.88rem; opacity: 0.75; line-height: 1.45; }
            .alert {
                margin: 0 0 1rem;
                padding: 0.85rem 1rem;
                border-radius: 0.65rem;
                border: 1px solid color-mix(in srgb, var(--brand-rose) 40%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 10%, transparent);
                font-size: 0.9rem;
            }
            .ficha {
                margin: 0 0 1.5rem;
                padding-bottom: 1.15rem;
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 22%, transparent);
            }
            .ficha-code {
                margin: 0 0 0.35rem;
                font-size: clamp(1.35rem, 3vw, 1.75rem);
                font-weight: 800;
                letter-spacing: -0.02em;
                font-variant-numeric: tabular-nums;
            }
            .estado {
                display: inline-block;
                margin: 0 0 0.85rem;
                padding: 0.2rem 0.65rem;
                border-radius: 9999px;
                font-size: 0.78rem;
                font-weight: 700;
                letter-spacing: 0.03em;
                text-transform: uppercase;
                border: 1px solid color-mix(in srgb, var(--brand-green) 45%, transparent);
                background: color-mix(in srgb, var(--brand-green) 12%, transparent);
                color: var(--brand-green);
            }
            .estado--despachado, .estado--desposte, .estado--salida {
                border-color: color-mix(in srgb, var(--brand-rose) 50%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 12%, transparent);
                color: var(--brand-rose);
            }
            .estado--decomisado {
                border-color: color-mix(in srgb, #ffb4a8 55%, transparent);
                background: color-mix(in srgb, #ffb4a8 14%, transparent);
                color: #ffb4a8;
            }
            .ficha-table-wrap {
                margin: 0 0 0.95rem;
                overflow: hidden;
                border-radius: 1rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 32%, transparent);
                background:
                    linear-gradient(145deg, rgba(8, 28, 20, 0.72), rgba(3, 10, 8, 0.88)),
                    radial-gradient(ellipse 90% 70% at 0% 0%, rgba(124, 232, 173, 0.12), transparent 55%);
                box-shadow:
                    inset 0 1px 0 rgba(124, 232, 173, 0.14),
                    0 12px 36px rgba(0, 0, 0, 0.28);
            }
            .ficha-table {
                width: 100%;
                border-collapse: collapse;
                min-width: 28rem;
                font-size: 0.9rem;
            }
            .ficha-table th,
            .ficha-table td {
                padding: 0.72rem 1rem;
                text-align: left;
                vertical-align: middle;
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 12%, transparent);
            }
            .ficha-table thead th {
                font-size: 0.68rem;
                font-weight: 800;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: color-mix(in srgb, var(--brand-green) 85%, #fff);
                background:
                    linear-gradient(90deg, color-mix(in srgb, var(--brand-green) 18%, transparent), color-mix(in srgb, var(--brand-rose) 8%, transparent));
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 28%, transparent);
            }
            .ficha-table tbody th {
                width: 12rem;
                font-weight: 700;
                font-size: 0.72rem;
                letter-spacing: 0.05em;
                text-transform: uppercase;
                color: rgba(244, 255, 250, 0.62);
                white-space: nowrap;
                position: relative;
                background: color-mix(in srgb, var(--brand-green) 4%, transparent);
            }
            .ficha-table tbody th::before {
                content: "";
                position: absolute;
                left: 0;
                top: 18%;
                bottom: 18%;
                width: 3px;
                border-radius: 9999px;
                background: color-mix(in srgb, var(--brand-green) 55%, transparent);
                opacity: 0.55;
            }
            .ficha-table tbody td {
                font-weight: 600;
                word-break: break-word;
                line-height: 1.4;
            }
            .ficha-table tbody tr {
                transition: background 0.18s ease;
            }
            .ficha-table tbody tr:hover td,
            .ficha-table tbody tr:hover th {
                background: color-mix(in srgb, var(--brand-green) 9%, transparent);
            }
            .ficha-table tbody tr:nth-child(even) td {
                background: rgba(255, 255, 255, 0.015);
            }
            .ficha-table tbody tr:last-child th,
            .ficha-table tbody tr:last-child td {
                border-bottom: none;
            }
            .ficha-table tr.is-key th::before {
                background: var(--brand-green);
                opacity: 1;
                box-shadow: 0 0 10px color-mix(in srgb, var(--brand-green) 55%, transparent);
            }
            .ficha-table tr.is-key td {
                font-size: 1.02rem;
                font-weight: 800;
                font-variant-numeric: tabular-nums;
                letter-spacing: -0.01em;
            }
            .ficha-table tr.is-plan th::before {
                background: var(--brand-rose);
                opacity: 0.9;
                box-shadow: 0 0 10px color-mix(in srgb, var(--brand-rose) 45%, transparent);
            }
            .ficha-table tr.is-alert-ok td { color: var(--cava-ok); }
            .ficha-table tr.is-alert-warn td { color: var(--cava-warn); }
            .ficha-table tr.is-alert-danger td { color: var(--cava-danger); }
            .ficha-table tr.is-alert-dev td { color: var(--cava-dev); }
            .ficha-table .val-mono {
                font-variant-numeric: tabular-nums;
                letter-spacing: 0.01em;
            }
            .ficha-table .val-muted { opacity: 0.55; font-weight: 500; }
            .ficha-table .chip-prog {
                display: inline-block;
                padding: 0.1rem 0.45rem;
                border-radius: 9999px;
                font-size: 0.75rem;
                font-weight: 800;
                letter-spacing: 0.04em;
                background: color-mix(in srgb, #38bdf8 28%, transparent);
                color: #e0f4ff;
                box-shadow: inset 0 0 0 1px color-mix(in srgb, #7dd3fc 55%, transparent);
                vertical-align: middle;
            }
            .ficha-pill {
                display: inline-flex;
                align-items: center;
                gap: 0.35rem;
                padding: 0.2rem 0.65rem;
                border-radius: 9999px;
                font-size: 0.78rem;
                font-weight: 700;
                letter-spacing: 0.03em;
                text-transform: uppercase;
                border: 1px solid color-mix(in srgb, var(--brand-green) 45%, transparent);
                background: color-mix(in srgb, var(--brand-green) 14%, transparent);
                color: var(--brand-green);
            }
            .ficha-pill--despachado,
            .ficha-pill--desposte,
            .ficha-pill--salida {
                border-color: color-mix(in srgb, var(--brand-rose) 50%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 12%, transparent);
                color: var(--brand-rose);
            }
            .ficha-pill--decomisado {
                border-color: color-mix(in srgb, #ffb4a8 55%, transparent);
                background: color-mix(in srgb, #ffb4a8 14%, transparent);
                color: #ffb4a8;
            }
            .ficha-pill--devolucion_stock {
                border-color: color-mix(in srgb, var(--cava-dev) 55%, transparent);
                background: color-mix(in srgb, var(--cava-dev) 16%, transparent);
                color: var(--cava-dev);
            }
            .chips { display: flex; flex-wrap: wrap; gap: 0.4rem; margin: 0 0 0.75rem; }
            .chip {
                font-size: 0.72rem;
                font-weight: 700;
                padding: 0.15rem 0.5rem;
                border-radius: 0.4rem;
                background: color-mix(in srgb, var(--brand-green) 18%, transparent);
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
            }
            .chip--dev {
                background: color-mix(in srgb, #b794f6 18%, transparent);
                border-color: color-mix(in srgb, #b794f6 45%, transparent);
            }
            .links { display: flex; flex-wrap: wrap; gap: 0.55rem; }
            .links a {
                font-size: 0.82rem;
                font-weight: 600;
                color: var(--brand-green);
                text-decoration: none;
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 45%, transparent);
            }
            .section-title {
                margin: 0 0 0.75rem;
                font-size: 1.05rem;
                font-weight: 700;
            }
            .timeline {
                list-style: none;
                margin: 0 0 1.75rem;
                padding: 0 0 0 0.35rem;
                border-left: 2px solid color-mix(in srgb, var(--brand-green) 35%, transparent);
            }
            .timeline li {
                position: relative;
                padding: 0 0 1.1rem 1.15rem;
            }
            .timeline li::before {
                content: "";
                position: absolute;
                left: -0.42rem;
                top: 0.35rem;
                width: 0.65rem;
                height: 0.65rem;
                border-radius: 50%;
                background: var(--brand-green);
                box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand-green) 22%, transparent);
            }
            .timeline li[data-tipo="destino"]::before {
                background: var(--brand-rose);
                box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand-rose) 22%, transparent);
            }
            .timeline li[data-tipo="adicional"]::before {
                background: #f0abfc;
                box-shadow: 0 0 0 3px color-mix(in srgb, #f0abfc 28%, transparent);
            }
            .timeline li[data-tipo="salida"]::before {
                background: #34d399;
                box-shadow: 0 0 0 3px color-mix(in srgb, #34d399 28%, transparent);
            }
            .timeline li[data-tipo="despacho"]::before,
            .timeline li[data-tipo="desposte"]::before {
                background: #2f6f9f;
                box-shadow: 0 0 0 3px color-mix(in srgb, #2f6f9f 22%, transparent);
            }
            .timeline li[data-tipo="decomiso"]::before {
                background: #b45309;
                box-shadow: 0 0 0 3px color-mix(in srgb, #b45309 22%, transparent);
            }
            .timeline .when {
                font-size: 0.75rem;
                font-weight: 600;
                opacity: 0.7;
                margin-bottom: 0.15rem;
            }
            .timeline .ttl { font-weight: 700; margin: 0 0 0.2rem; }
            .timeline .det { margin: 0; font-size: 0.86rem; opacity: 0.85; line-height: 1.4; }
            .timeline a { color: var(--brand-rose); }
            .cava-wrap { margin-top: 0.25rem; }
            .cava-svg {
                width: 100%;
                height: auto;
                min-height: 16rem;
                display: block;
                background:
                    radial-gradient(ellipse 80% 60% at 15% 20%, rgba(124, 232, 173, 0.12), transparent 55%),
                    radial-gradient(ellipse 70% 50% at 90% 80%, rgba(167, 139, 250, 0.1), transparent 50%),
                    linear-gradient(180deg, rgba(4, 18, 14, 0.95), rgba(2, 8, 6, 0.98));
                border-radius: 0.85rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 28%, transparent);
                box-shadow:
                    inset 0 1px 0 rgba(124, 232, 173, 0.12),
                    0 0 40px rgba(124, 232, 173, 0.06);
            }
            .cava-legend {
                display: flex;
                flex-wrap: wrap;
                gap: 0.55rem 1rem;
                margin: 0.65rem 0 0;
                padding: 0;
                list-style: none;
                font-size: 0.78rem;
                font-weight: 600;
            }
            .cava-legend li {
                display: inline-flex;
                align-items: center;
                gap: 0.4rem;
                opacity: 0.9;
            }
            .cava-legend i {
                width: 0.7rem;
                height: 0.7rem;
                border-radius: 9999px;
                box-shadow: 0 0 8px currentColor;
            }
            .cava-legend .lg-ok { color: var(--cava-ok); background: var(--cava-ok); }
            .cava-legend .lg-warn { color: var(--cava-warn); background: var(--cava-warn); }
            .cava-legend .lg-danger { color: var(--cava-danger); background: var(--cava-danger); }
            .cava-legend .lg-dev { color: var(--cava-dev); background: var(--cava-dev); }
            .cava-total {
                display: flex;
                flex-wrap: wrap;
                align-items: baseline;
                gap: 0.45rem 0.85rem;
                margin: 0.85rem 0 0.35rem;
                padding: 0.75rem 1rem;
                border-radius: 0.65rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
                background: color-mix(in srgb, var(--brand-green) 14%, transparent);
            }
            .cava-total-num {
                font-size: clamp(1.85rem, 4.5vw, 2.45rem);
                font-weight: 800;
                line-height: 1;
                letter-spacing: -0.03em;
                color: var(--brand-green);
                font-variant-numeric: tabular-nums;
            }
            .cava-total-label {
                font-size: 1rem;
                font-weight: 700;
            }
            .cava-total-sub {
                flex: 1 1 100%;
                margin: 0.15rem 0 0;
                font-size: 0.82rem;
                opacity: 0.75;
            }
            .cava-hint {
                margin: 0.35rem 0 0;
                font-size: 0.78rem;
                opacity: 0.65;
            }
            .sug-list { list-style: none; margin: 0.75rem 0 0; padding: 0; }
            .sug-list a {
                display: flex;
                justify-content: space-between;
                gap: 0.75rem;
                padding: 0.55rem 0;
                color: var(--text);
                text-decoration: none;
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 18%, transparent);
                font-weight: 600;
            }
            .sug-list a:hover { color: var(--brand-green); }
            .hl-backdrop {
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
            .hl-backdrop.is-open { display: flex; }
            .hl-dialog {
                position: relative;
                width: 100%;
                max-width: 44rem;
                max-height: min(85vh, 32rem);
                display: flex;
                flex-direction: column;
                border-radius: 1rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 40%, transparent);
                background: rgba(6, 18, 14, 0.96);
                box-shadow: 0 24px 48px rgba(0, 0, 0, 0.45);
            }
            .hl-dialog__head {
                padding: 0.85rem 1rem;
                border-bottom: 1px solid color-mix(in srgb, var(--brand-green) 25%, transparent);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 0.75rem;
            }
            .hl-dialog__head h2 {
                margin: 0;
                font-size: 0.95rem;
                font-weight: 700;
            }
            .hl-dialog__body {
                flex: 1;
                overflow: auto;
                padding: 0.75rem 1rem 1rem;
                font-size: 0.84rem;
                line-height: 1.5;
            }
            .hl-dialog__meta {
                margin: 0 0 0.55rem;
                font-size: 0.78rem;
                color: color-mix(in srgb, var(--text) 78%, transparent);
            }
            .hl-detalle-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.78rem;
            }
            .hl-detalle-table th,
            .hl-detalle-table td {
                border: 1px solid color-mix(in srgb, var(--brand-green) 28%, rgba(0, 0, 0, 0.5));
                padding: 0.35rem 0.45rem;
                text-align: left;
                vertical-align: middle;
                word-break: break-word;
                overflow-wrap: anywhere;
            }
            .hl-detalle-table th {
                background: color-mix(in srgb, var(--brand-green) 18%, transparent);
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.03em;
                font-size: 0.62rem;
            }
            .hl-detalle-table th:first-child,
            .hl-detalle-table td:first-child,
            .hl-detalle-table th:last-child,
            .hl-detalle-table td:last-child {
                width: 0.01%;
                white-space: nowrap;
                word-break: normal;
                overflow-wrap: normal;
            }
            .hl-detalle-table tr.is-current-code td {
                background: color-mix(in srgb, var(--brand-green) 16%, transparent);
                font-weight: 700;
            }
            .hl-chip-adicional {
                display: inline-block;
                margin-left: 0.35rem;
                padding: 0.1rem 0.4rem;
                border-radius: 9999px;
                font-size: 0.62rem;
                font-weight: 800;
                text-transform: uppercase;
                background: color-mix(in srgb, var(--brand-rose) 22%, transparent);
                color: #ffe9fc;
                white-space: nowrap;
            }
            .hl-chip-prog {
                display: inline-block;
                padding: 0.1rem 0.45rem;
                border-radius: 9999px;
                font-size: 0.68rem;
                font-weight: 800;
                background: color-mix(in srgb, #38bdf8 28%, transparent);
                color: #e0f4ff;
                box-shadow: inset 0 0 0 1px color-mix(in srgb, #7dd3fc 55%, transparent);
                white-space: nowrap;
            }
            .hl-dialog__foot {
                padding: 0.65rem 1rem;
                border-top: 1px solid color-mix(in srgb, var(--brand-green) 22%, transparent);
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 0.5rem;
            }
            .hl-dialog__foot a {
                font-size: 0.78rem;
                font-weight: 700;
                color: var(--brand-rose);
                text-decoration: none;
            }
            .hl-dialog__foot a:hover { text-decoration: underline; }
            .hl-btn-close {
                padding: 0.4rem 0.85rem;
                border-radius: 6px;
                border: 1px solid color-mix(in srgb, var(--brand-rose) 45%, transparent);
                background: color-mix(in srgb, var(--brand-rose) 12%, transparent);
                color: var(--brand-rose);
                font-size: 0.75rem;
                font-weight: 700;
                cursor: pointer;
                font-family: inherit;
            }
            .hl-msg-err {
                margin: 0;
                color: #fecaca;
                font-weight: 600;
            }
            .btn-ir-arriba {
                position: absolute;
                right: 1.5rem;
                bottom: 3.95rem;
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
            .btn-ir-arriba:hover { filter: brightness(1.08); }
            .btn-ir-arriba:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
            .btn-ir-arriba svg { width: 1.2rem; height: 1.2rem; }
        </style>
    </head>
    <body>
        @include('partials.logo-institucional')
        <header class="page-bar">
            <div>
                <h1>Historial del producto</h1>
                <p class="sub">Consulta el recorrido de un código: ingreso, días en cava y salida (despacho, desposte o decomiso).</p>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">
                @include('partials.link-volver')
                <a class="link-menu" href="{{ route('menu') }}">← Menú</a>
            </div>
        </header>

        <section class="sheet" aria-label="Historial por código">
            <form class="search" method="get" action="{{ route('historial.lenguas') }}" autocomplete="off">
                <label for="hl-q">Código de lengua</label>
                <div class="search-row">
                    <input
                        id="hl-q"
                        type="search"
                        name="q"
                        value="{{ $q }}"
                        placeholder="Ej. 2612-02693-6000"
                        maxlength="80"
                        required
                        aria-autocomplete="list"
                        aria-controls="hl-suggest"
                    />
                    <button type="submit">Buscar</button>
                </div>
                <ul class="suggest" id="hl-suggest" role="listbox" hidden></ul>
            </form>

            @if ($q === '')
                <p class="muted">Escriba un id de producto para ver su ficha, línea de tiempo y gráfica de días en cava.</p>
            @elseif (! empty($resultado['sugerencias']))
                <div class="alert" role="status">Varios códigos coinciden. Elija uno:</div>
                <ul class="sug-list">
                    @foreach ($resultado['sugerencias'] as $s)
                        <li>
                            <a href="{{ route('historial.lenguas', ['q' => $s['id_producto']]) }}">
                                <span>{{ $s['id_producto'] }}</span>
                                <span class="st">{{ $s['estado'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @elseif (! $resultado['encontrado'])
                <div class="alert" role="alert">No se encontró el código «{{ $q }}» en la réplica local.</div>
            @else
                @php
                    $r = $resultado['resumen'];
                    $estadoClass = 'estado--'.$r['estado'];
                    $diasCavaNum = $r['dias_en_cava'];
                    $alertaCava = 'ok';
                    if ($r['es_devolucion'] ?? false) {
                        $alertaCava = 'dev';
                    } elseif (is_numeric($diasCavaNum) && (int) $diasCavaNum > 4) {
                        $alertaCava = 'danger';
                    } elseif (is_numeric($diasCavaNum) && (int) $diasCavaNum >= 3) {
                        $alertaCava = 'warn';
                    }
                    $vidaNum = null;
                    if (isset($r['fecha_registro']) && $r['fecha_registro'] !== null) {
                        $vidaNum = \App\Support\VencimientoLengua::diasHastaVencimiento(
                            \Carbon\Carbon::parse($r['fecha_registro'], \App\Support\VencimientoLengua::zona())
                        );
                    }
                    $alertaVida = 'ok';
                    if ($vidaNum !== null && $vidaNum < 0) {
                        $alertaVida = 'danger';
                    } elseif ($vidaNum !== null && $vidaNum <= 1) {
                        $alertaVida = 'warn';
                    }
                @endphp
                <article class="ficha">
                    <h2 class="ficha-code">{{ $r['id_producto'] }}</h2>
                    <span class="estado {{ $estadoClass }}">{{ $r['estado_label'] }}</span>
                    <div class="chips">
                        @if ($r['es_adicional']) <span class="chip">ADI.</span> @endif
                        @if ($r['es_salida']) <span class="chip">SAL.</span> @endif
                        @if ($r['es_devolucion']) <span class="chip chip--dev">Devolución</span> @endif
                    </div>
                    <div class="ficha-table-wrap">
                        <table class="ficha-table">
                            <thead>
                                <tr>
                                    <th scope="col">Campo</th>
                                    <th scope="col">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="is-key">
                                    <th scope="row">Código</th>
                                    <td class="val-mono">{{ $r['id_producto'] }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">Estado</th>
                                    <td>
                                        <span class="ficha-pill ficha-pill--{{ $r['estado'] }}">{{ $r['estado_label'] }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">Propietario</th>
                                    <td>{{ $r['propietario'] !== '' ? $r['propietario'] : '—' }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">Destino</th>
                                    <td>{{ $r['destino'] !== '' ? $r['destino'] : '—' }}</td>
                                </tr>
                                <tr class="is-plan">
                                    <th scope="row">Plan de faena</th>
                                    <td>{{ $r['plan_faena_texto'] ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">Programación</th>
                                    <td>
                                        @if (! empty($r['programacion']))
                                            <span class="chip-prog">{{ $r['programacion'] }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">Fecha registro</th>
                                    <td class="val-mono">
                                        {{ $r['fecha_registro'] ?? '—' }}
                                        @if (! empty($r['hora_registro']))
                                            <span class="val-muted">· {{ $r['hora_registro'] }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">Peso</th>
                                    <td class="val-mono">{{ $r['peso_texto'] ?? '—' }}</td>
                                </tr>
                                <tr class="is-alert-{{ $alertaCava }}">
                                    <th scope="row">Días en cava</th>
                                    <td>{{ $r['dias_en_cava_texto'] }}</td>
                                </tr>
                                <tr class="is-alert-{{ $alertaVida }}">
                                    <th scope="row">Vida útil</th>
                                    <td>{{ $r['vida_util_texto'] }}</td>
                                </tr>
                                <tr class="is-alert-{{ $alertaVida }}">
                                    <th scope="row">Vencimiento</th>
                                    <td class="val-mono">{{ $r['fecha_vencimiento'] }}</td>
                                </tr>
                                <tr>
                                    <th scope="row">Salida</th>
                                    <td>{{ $r['despachado_at'] ?? 'Aún en stock' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="links">
                        @if (! empty($r['pdf_url']) && $canEntrega)
                            <a href="{{ $r['pdf_url'] }}" target="_blank" rel="noopener">PDF conformidad</a>
                        @endif
                        @if (! empty($r['llave_url']) && $canEntrega)
                            <a href="{{ $r['llave_url'] }}" target="_blank" rel="noopener">Llave de destinos</a>
                        @endif
                        @if (! empty($r['historial_despacho_url']) && $canHistorialDespacho)
                            <a href="{{ $r['historial_despacho_url'] }}">Ver en historial de despacho</a>
                        @endif
                    </div>
                </article>

                <h3 class="section-title">Línea de tiempo</h3>
                <ol class="timeline">
                    @foreach ($resultado['eventos'] as $ev)
                        <li @if (! empty($ev['tipo'])) data-tipo="{{ $ev['tipo'] }}" @endif>
                            <div class="when">{{ $ev['at'] }}</div>
                            <p class="ttl">{{ $ev['titulo'] }}</p>
                            <p class="det">
                                {{ $ev['detalle'] }}
                                @if (! empty($ev['url']) && $canHistorialDespacho)
                                    · <a
                                        href="{{ $ev['url'] }}"
                                        @if (! empty($ev['detalle_json_url']))
                                            class="js-hl-detalle"
                                            data-detalle-url="{{ $ev['detalle_json_url'] }}"
                                            data-dialog-title="{{ $ev['detalle_titulo'] ?? 'Detalle del movimiento' }}"
                                            data-current-code="{{ $r['id_producto'] }}"
                                        @endif
                                    >Detalle</a>
                                @endif
                                @if (! empty($ev['pdf_url']) && $canEntrega)
                                    · <a href="{{ $ev['pdf_url'] }}" target="_blank" rel="noopener">PDF</a>
                                @endif
                                @if (! empty($ev['llave_url']) && $canEntrega)
                                    · <a href="{{ $ev['llave_url'] }}" target="_blank" rel="noopener">Llave</a>
                                @endif
                            </p>
                        </li>
                    @endforeach
                </ol>

                <h3 class="section-title">Días en cava</h3>
                <div class="cava-wrap">
                    @if (empty($resultado['serie_cava']))
                        <p class="muted">Sin fecha de registro para graficar.</p>
                    @else
                        <svg
                            class="cava-svg"
                            id="cava-chart"
                            viewBox="0 0 720 280"
                            role="img"
                            aria-label="Gráfica de días en cava: eje X días calendario, eje Y conteo de días en existencia"
                        ></svg>
                        <ul class="cava-legend" aria-label="Leyenda de colores">
                            <li><i class="lg-ok" aria-hidden="true"></i> En vida útil</li>
                            <li><i class="lg-warn" aria-hidden="true"></i> Próxima a vencer</li>
                            <li><i class="lg-danger" aria-hidden="true"></i> Vencida</li>
                            <li><i class="lg-dev" aria-hidden="true"></i> Devolución</li>
                        </ul>
                        <div class="cava-total" id="cava-total" hidden>
                            <span class="cava-total-num" id="cava-total-num">0</span>
                            <span class="cava-total-label" id="cava-total-label">días en cava</span>
                            <p class="cava-total-sub" id="cava-total-sub"></p>
                        </div>
                        <p class="cava-hint" id="cava-hint"></p>
                    @endif
                </div>
            @endif
        </section>

        <div class="hl-backdrop" id="hl-backdrop" role="presentation" aria-hidden="true" hidden>
            <div class="hl-dialog" role="dialog" aria-modal="true" aria-labelledby="hl-dialog-title" id="hl-dialog">
                <div class="hl-dialog__head">
                    <h2 id="hl-dialog-title">Detalle del movimiento</h2>
                </div>
                <div class="hl-dialog__body" id="hl-dialog-body">
                    <p class="muted" style="margin:0">Cargando…</p>
                </div>
                <button
                    type="button"
                    id="hl-btn-ir-arriba"
                    class="btn-ir-arriba"
                    title="Ir al inicio"
                    aria-label="Volver al inicio del listado"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 19V5" />
                        <path d="M5 12l7-7 7 7" />
                    </svg>
                </button>
                <div class="hl-dialog__foot">
                    <a id="hl-dialog-full-link" href="#">Abrir en Historial de despacho →</a>
                    <button type="button" class="hl-btn-close" id="hl-dialog-close">Cerrar</button>
                </div>
            </div>
        </div>

        <script>
            (function () {
                var input = document.getElementById('hl-q');
                var list = document.getElementById('hl-suggest');
                var url = @json($sugerenciasUrl ?? '');
                var timer = null;
                if (!input || !list || !url || typeof fetch !== 'function') {
                    // continue to chart
                } else {
                    function closeSug() {
                        list.classList.remove('is-open');
                        list.hidden = true;
                        list.innerHTML = '';
                    }
                    function openSug(rows) {
                        list.innerHTML = '';
                        if (!rows || !rows.length) {
                            closeSug();
                            return;
                        }
                        rows.forEach(function (r) {
                            var li = document.createElement('li');
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.setAttribute('role', 'option');
                            btn.innerHTML = '<span></span><span class="st"></span>';
                            btn.querySelector('span').textContent = r.id_producto || '';
                            btn.querySelector('.st').textContent = r.estado || '';
                            btn.addEventListener('click', function () {
                                input.value = r.id_producto || '';
                                closeSug();
                                input.form && input.form.submit();
                            });
                            li.appendChild(btn);
                            list.appendChild(li);
                        });
                        list.hidden = false;
                        list.classList.add('is-open');
                    }
                    input.addEventListener('input', function () {
                        clearTimeout(timer);
                        var q = String(input.value || '').trim();
                        if (q.length < 2) {
                            closeSug();
                            return;
                        }
                        timer = setTimeout(function () {
                            fetch(url + (url.indexOf('?') >= 0 ? '&' : '?') + 'q=' + encodeURIComponent(q), {
                                headers: { Accept: 'application/json' },
                                credentials: 'same-origin',
                            })
                                .then(function (res) { return res.json(); })
                                .then(function (json) { openSug(json.rows || []); })
                                .catch(function () { closeSug(); });
                        }, 220);
                    });
                    document.addEventListener('click', function (ev) {
                        if (!ev.target.closest('.search')) closeSug();
                    });
                }

                @php
                    $serieCavaJson = $resultado['serie_cava'] ?? [];
                    $estadoResumen = (string) (($resultado['resumen']['estado'] ?? ''));
                    $enStockCava = in_array($estadoResumen, ['en_stock', 'devolucion_stock'], true);
                    $esDevolucionCava = (bool) (($resultado['resumen']['es_devolucion'] ?? false));
                @endphp
                var serie = @json($serieCavaJson);
                var enStock = @json($enStockCava);
                var esDevolucion = @json($esDevolucionCava);
                var svg = document.getElementById('cava-chart');
                var hint = document.getElementById('cava-hint');
                if (!svg || !serie || !serie.length) return;

                var COL = {
                    ok: '#7ce8ad',
                    warn: '#ffc56e',
                    danger: '#ff8f8f',
                    dev: '#a78bfa',
                    grid: 'rgba(124,232,173,0.12)',
                    text: 'rgba(244,255,250,0.72)'
                };
                // Misma lógica inventario: vida útil = 4 − días en cava.
                // <3 ok · 3–4 por vencer · >4 vencida
                function banda(dias) {
                    var d = Number(dias) || 0;
                    if (d > 4) return 'danger';
                    if (d >= 3) return 'warn';
                    return 'ok';
                }
                function colorBanda(b) {
                    return COL[b] || COL.ok;
                }

                var n = serie.length;
                var slot = n <= 8 ? 72 : (n <= 16 ? 52 : 40);
                var pad = { t: 32, r: 26, b: 78, l: 50 };
                var W = Math.max(720, pad.l + pad.r + Math.max(1, n) * slot);
                var H = 280;
                svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
                while (svg.firstChild) svg.removeChild(svg.firstChild);

                var innerW = W - pad.l - pad.r;
                var innerH = H - pad.t - pad.b;
                var maxY = 0;
                serie.forEach(function (p) {
                    if (Number(p.dias_en_cava) > maxY) maxY = Number(p.dias_en_cava);
                });
                if (maxY < 1) maxY = 1;
                function xAt(i) {
                    if (n <= 1) return pad.l + innerW / 2;
                    return pad.l + (i / (n - 1)) * innerW;
                }
                function yAt(v) {
                    return pad.t + innerH - (Number(v) / maxY) * innerH;
                }
                function etiquetaX(p) {
                    if (p.etiqueta) return String(p.etiqueta);
                    if (p.dia_corto && p.fecha) {
                        var parts = String(p.fecha).split('-');
                        if (parts.length === 3) return p.dia_corto + ' ' + parts[2] + '/' + parts[1];
                    }
                    return String(p.dia_nombre || p.fecha || '');
                }

                var ns = 'http://www.w3.org/2000/svg';
                function el(name, attrs) {
                    var node = document.createElementNS(ns, name);
                    Object.keys(attrs || {}).forEach(function (k) { node.setAttribute(k, attrs[k]); });
                    return node;
                }

                var defs = el('defs', {});
                var glow = el('filter', { id: 'cavaGlow', x: '-40%', y: '-40%', width: '180%', height: '180%' });
                glow.appendChild(el('feGaussianBlur', { stdDeviation: '3.2', result: 'b' }));
                var merge = el('feMerge', {});
                merge.appendChild(el('feMergeNode', { in: 'b' }));
                merge.appendChild(el('feMergeNode', { in: 'SourceGraphic' }));
                glow.appendChild(merge);
                defs.appendChild(glow);

                var softGlow = el('filter', { id: 'cavaSoft', x: '-50%', y: '-50%', width: '200%', height: '200%' });
                softGlow.appendChild(el('feGaussianBlur', { stdDeviation: '6', result: 'b' }));
                var merge2 = el('feMerge', {});
                merge2.appendChild(el('feMergeNode', { in: 'b' }));
                merge2.appendChild(el('feMergeNode', { in: 'SourceGraphic' }));
                softGlow.appendChild(merge2);
                defs.appendChild(softGlow);

                var areaGrad = el('linearGradient', {
                    id: 'cavaArea', x1: '0', y1: '0', x2: '0', y2: '1'
                });
                var tipColor = esDevolucion ? COL.dev : colorBanda(banda(serie[serie.length - 1].dias_en_cava));
                areaGrad.appendChild(el('stop', { offset: '0%', 'stop-color': tipColor, 'stop-opacity': '0.38' }));
                areaGrad.appendChild(el('stop', { offset: '55%', 'stop-color': tipColor, 'stop-opacity': '0.1' }));
                areaGrad.appendChild(el('stop', { offset: '100%', 'stop-color': tipColor, 'stop-opacity': '0' }));
                defs.appendChild(areaGrad);

                // Gradiente horizontal de la línea según bandas a lo largo del tiempo
                var lineGrad = el('linearGradient', {
                    id: 'cavaLine', x1: '0', y1: '0', x2: '1', y2: '0'
                });
                serie.forEach(function (p, i) {
                    var pct = n <= 1 ? 0 : (i / (n - 1)) * 100;
                    var c = esDevolucion && i === n - 1
                        ? COL.dev
                        : colorBanda(banda(p.dias_en_cava));
                    lineGrad.appendChild(el('stop', {
                        offset: pct + '%',
                        'stop-color': c,
                        'stop-opacity': '1'
                    }));
                });
                defs.appendChild(lineGrad);
                svg.appendChild(defs);

                // Bandas de fondo (vida útil / por vencer / vencida) sobre el eje Y
                function bandRect(y0, y1, fill, opacity) {
                    var top = Math.min(yAt(y0), yAt(y1));
                    var h = Math.abs(yAt(y0) - yAt(y1));
                    if (h < 1) return;
                    svg.appendChild(el('rect', {
                        x: pad.l, y: top, width: innerW, height: h,
                        fill: fill, opacity: String(opacity),
                        rx: '0'
                    }));
                }
                var okTop = Math.min(maxY, 2.999);
                bandRect(0, okTop, COL.ok, 0.05);
                if (maxY >= 3) {
                    bandRect(3, Math.min(maxY, 4), COL.warn, 0.07);
                }
                if (maxY > 4) {
                    bandRect(4.001, maxY, COL.danger, 0.08);
                }
                if (esDevolucion) {
                    svg.appendChild(el('rect', {
                        x: pad.l, y: pad.t, width: innerW, height: innerH,
                        fill: COL.dev, opacity: '0.04'
                    }));
                }

                // Grid futurista
                var yTicks = Math.min(maxY, 8);
                for (var g = 0; g <= yTicks; g++) {
                    var val = Math.round((maxY * g) / yTicks);
                    var gy = yAt(val);
                    svg.appendChild(el('line', {
                        x1: pad.l, y1: gy, x2: W - pad.r, y2: gy,
                        stroke: COL.grid, 'stroke-width': '1',
                        'stroke-dasharray': g === 0 || g === yTicks ? '0' : '3 5'
                    }));
                    var lab = el('text', {
                        x: pad.l - 8, y: gy + 4,
                        fill: COL.text,
                        'font-size': '11', 'text-anchor': 'end',
                        'font-family': 'Instrument Sans, ui-sans-serif, system-ui, sans-serif'
                    });
                    lab.textContent = String(val);
                    svg.appendChild(lab);
                }
                var yTitle = el('text', {
                    x: 14, y: pad.t + innerH / 2,
                    fill: 'rgba(244,255,250,0.4)',
                    'font-size': '10',
                    'text-anchor': 'middle',
                    'font-family': 'Instrument Sans, ui-sans-serif, system-ui, sans-serif',
                    transform: 'rotate(-90 14 ' + (pad.t + innerH / 2) + ')'
                });
                yTitle.textContent = 'Días en cava';
                svg.appendChild(yTitle);

                // Área bajo la curva + trazo neón
                var dLine = '';
                var dArea = '';
                serie.forEach(function (p, i) {
                    var x = xAt(i), y = yAt(p.dias_en_cava);
                    dLine += (i === 0 ? 'M' : 'L') + x + ' ' + y + ' ';
                    if (i === 0) {
                        dArea = 'M' + x + ' ' + (pad.t + innerH) + ' L' + x + ' ' + y + ' ';
                    } else {
                        dArea += 'L' + x + ' ' + y + ' ';
                    }
                    if (i === n - 1) {
                        dArea += 'L' + x + ' ' + (pad.t + innerH) + ' Z';
                    }
                });
                svg.appendChild(el('path', {
                    d: dArea.trim(),
                    fill: 'url(#cavaArea)',
                    stroke: 'none'
                }));
                // Halo
                svg.appendChild(el('path', {
                    d: dLine.trim(),
                    fill: 'none',
                    stroke: tipColor,
                    'stroke-width': '7',
                    'stroke-opacity': '0.22',
                    'stroke-linejoin': 'round',
                    'stroke-linecap': 'round',
                    filter: 'url(#cavaSoft)'
                }));
                svg.appendChild(el('path', {
                    d: dLine.trim(),
                    fill: 'none',
                    stroke: 'url(#cavaLine)',
                    'stroke-width': '2.75',
                    'stroke-linejoin': 'round',
                    'stroke-linecap': 'round',
                    filter: 'url(#cavaGlow)'
                }));

                // Puntos + etiquetas X
                var rotar = n > 10;
                serie.forEach(function (p, i) {
                    var x = xAt(i);
                    var y = yAt(p.dias_en_cava);
                    var b = banda(p.dias_en_cava);
                    var c = colorBanda(b);
                    if (esDevolucion && i === n - 1) c = COL.dev;
                    var esUltimo = i === n - 1;
                    // anillo exterior
                    svg.appendChild(el('circle', {
                        cx: x, cy: y, r: esUltimo ? 9 : 6.5,
                        fill: 'none',
                        stroke: c,
                        'stroke-width': '1.25',
                        'stroke-opacity': '0.35'
                    }));
                    svg.appendChild(el('circle', {
                        cx: x, cy: y,
                        r: esUltimo ? 5.2 : 3.8,
                        fill: c,
                        filter: 'url(#cavaGlow)'
                    }));
                    // núcleo
                    svg.appendChild(el('circle', {
                        cx: x, cy: y,
                        r: esUltimo ? 2.1 : 1.5,
                        fill: '#f4fffa'
                    }));
                    svg.appendChild(el('line', {
                        x1: x, y1: pad.t + innerH,
                        x2: x, y2: pad.t + innerH + 6,
                        stroke: 'rgba(244,255,250,0.3)', 'stroke-width': '1'
                    }));
                    var tx = el('text', {
                        x: x,
                        y: pad.t + innerH + (rotar ? 14 : 20),
                        fill: COL.text,
                        'font-size': n > 18 ? '9' : '11',
                        'text-anchor': rotar ? 'end' : 'middle',
                        'font-family': 'Instrument Sans, ui-sans-serif, system-ui, sans-serif'
                    });
                    if (rotar) {
                        tx.setAttribute('transform', 'rotate(-48 ' + x + ' ' + (pad.t + innerH + 14) + ')');
                    }
                    tx.textContent = etiquetaX(p);
                    svg.appendChild(tx);
                });

                var first = serie[0];
                var last = serie[serie.length - 1];
                var totalDias = Number(last.dias_en_cava) || 0;
                var desde = (first.dia_nombre || '') + ' ' + (first.fecha || '');
                var hasta = (last.dia_nombre || '') + ' ' + (last.fecha || '');
                var totalBox = document.getElementById('cava-total');
                var totalNum = document.getElementById('cava-total-num');
                var totalLabel = document.getElementById('cava-total-label');
                var totalSub = document.getElementById('cava-total-sub');
                if (totalBox && totalNum && totalLabel && totalSub) {
                    var lastBanda = banda(totalDias);
                    var accent = esDevolucion ? COL.dev : colorBanda(lastBanda);
                    totalNum.textContent = String(totalDias);
                    totalNum.style.color = accent;
                    totalBox.style.borderColor = accent;
                    totalBox.style.background = 'color-mix(in srgb, ' + accent + ' 16%, transparent)';
                    totalLabel.textContent = totalDias === 1 ? 'día en cava' : 'días en cava';
                    var estadoTxt = esDevolucion
                        ? 'devolución'
                        : (lastBanda === 'danger' ? 'vencida' : (lastBanda === 'warn' ? 'próxima a vencer' : 'en vida útil'));
                    totalSub.textContent =
                        'Desde ' + desde.trim() + ' hasta ' + hasta.trim() +
                        (enStock ? ' (aún en stock)' : ' al salir') +
                        ' · ' + estadoTxt + '.';
                    totalBox.hidden = false;
                }
                if (hint) {
                    hint.textContent = 'Colores: verde = vida útil · ámbar = próxima a vencer · rojo = vencida · morado = devolución. X: día · Y: días en cava.';
                }
            })();

            (function () {
                var backdrop = document.getElementById('hl-backdrop');
                var dialog = document.getElementById('hl-dialog');
                var titleEl = document.getElementById('hl-dialog-title');
                var bodyEl = document.getElementById('hl-dialog-body');
                var fullLinkEl = document.getElementById('hl-dialog-full-link');
                var closeBtn = document.getElementById('hl-dialog-close');
                var btnArriba = document.getElementById('hl-btn-ir-arriba');
                var umbralArriba = 120;
                if (!backdrop || !bodyEl) return;

                function actualizarBtnArriba() {
                    if (!btnArriba) return;
                    btnArriba.classList.toggle('is-visible', bodyEl.scrollTop > umbralArriba);
                }

                if (btnArriba) {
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
                    bodyEl.scrollTop = 0;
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

                function celda(v) {
                    if (v == null) return '—';
                    var t = String(v).trim();
                    return t === '' ? '—' : t;
                }

                document.querySelectorAll('.js-hl-detalle').forEach(function (link) {
                    link.addEventListener('click', function (ev) {
                        if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || ev.button !== 0) {
                            return;
                        }
                        var jsonUrl = link.getAttribute('data-detalle-url');
                        if (!jsonUrl) return;
                        ev.preventDefault();

                        var title = link.getAttribute('data-dialog-title') || 'Detalle del movimiento';
                        var currentCode = String(link.getAttribute('data-current-code') || '').trim().toUpperCase();
                        if (titleEl) titleEl.textContent = title;
                        if (fullLinkEl) {
                            var href = link.getAttribute('href') || '';
                            fullLinkEl.href = href;
                            fullLinkEl.hidden = !href;
                        }
                        bodyEl.innerHTML = '<p class="muted" style="margin:0">Cargando detalle…</p>';
                        openModal();

                        fetch(jsonUrl, {
                            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                            credentials: 'same-origin',
                        })
                            .then(function (r) {
                                if (!r.ok) throw new Error('HTTP ' + r.status);
                                return r.json();
                            })
                            .then(function (json) {
                                if (!json || !json.ok) {
                                    bodyEl.innerHTML = '<p class="hl-msg-err">' + esc((json && json.message) || 'No se pudo cargar el detalle.') + '</p>';
                                    return;
                                }
                                var lineas = Array.isArray(json.lineas) ? json.lineas : [];
                                var meta = [];
                                if (json.fecha_texto && json.fecha_texto !== '—') meta.push(json.fecha_texto);
                                if (json.placa) meta.push('Placa: ' + json.placa);
                                if (json.conductor) meta.push('Conductor: ' + json.conductor);
                                if (json.empresa) meta.push('Operador: ' + json.empresa);
                                if (json.usuario) meta.push('Usuario: ' + json.usuario);

                                bodyEl.innerHTML = '';
                                if (meta.length) {
                                    var metaP = document.createElement('p');
                                    metaP.className = 'hl-dialog__meta';
                                    metaP.textContent = meta.join(' · ');
                                    bodyEl.appendChild(metaP);
                                }
                                var intro = document.createElement('p');
                                intro.className = 'muted';
                                intro.style.margin = '0 0 0.55rem';
                                intro.textContent = lineas.length + ' lengua(s) en este movimiento.';
                                bodyEl.appendChild(intro);

                                if (!lineas.length) {
                                    return;
                                }

                                var wrap = document.createElement('div');
                                wrap.style.overflowX = 'auto';
                                var table = document.createElement('table');
                                table.className = 'hl-detalle-table';
                                table.setAttribute('aria-label', 'Líneas del movimiento');
                                var thead = document.createElement('thead');
                                var thr = document.createElement('tr');
                                ['Id producto', 'Propietario', 'Destino', 'Programación'].forEach(function (lbl) {
                                    var th = document.createElement('th');
                                    th.scope = 'col';
                                    th.textContent = lbl;
                                    thr.appendChild(th);
                                });
                                thead.appendChild(thr);
                                table.appendChild(thead);

                                var tbody = document.createElement('tbody');
                                lineas.forEach(function (row) {
                                    var tr = document.createElement('tr');
                                    var codeStr = String(row.id_producto || '').trim().toUpperCase();
                                    if (currentCode && codeStr === currentCode) {
                                        tr.className = 'is-current-code';
                                    }

                                    var tdCode = document.createElement('td');
                                    tdCode.textContent = celda(row.id_producto);
                                    tr.appendChild(tdCode);

                                    var tdProp = document.createElement('td');
                                    tdProp.textContent = celda(row.propietario);
                                    if (row.es_adicional) {
                                        var chip = document.createElement('span');
                                        chip.className = 'hl-chip-adicional';
                                        chip.textContent = 'Adicional';
                                        tdProp.appendChild(chip);
                                    }
                                    tr.appendChild(tdProp);

                                    var tdDest = document.createElement('td');
                                    tdDest.textContent = celda(row.destino);
                                    tr.appendChild(tdDest);

                                    var tdProg = document.createElement('td');
                                    var progTxt = celda(row.programacion);
                                    if (progTxt !== '—') {
                                        var chipP = document.createElement('span');
                                        chipP.className = 'hl-chip-prog';
                                        chipP.textContent = progTxt;
                                        tdProg.appendChild(chipP);
                                    } else {
                                        tdProg.textContent = '—';
                                    }
                                    tr.appendChild(tdProg);

                                    tbody.appendChild(tr);
                                });
                                table.appendChild(tbody);
                                wrap.appendChild(table);
                                bodyEl.appendChild(wrap);
                            })
                            .catch(function () {
                                bodyEl.innerHTML = '<p class="hl-msg-err">No se pudo cargar el detalle. Revise la sesión o la red.</p>';
                            });
                    });
                });

                if (closeBtn) closeBtn.addEventListener('click', closeModal);
                backdrop.addEventListener('click', function (e) {
                    if (e.target === backdrop) closeModal();
                });
                if (dialog) {
                    dialog.addEventListener('click', function (e) { e.stopPropagation(); });
                }
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && backdrop.classList.contains('is-open')) {
                        closeModal();
                    }
                });
            })();
        </script>
    </body>
</html>

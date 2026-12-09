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
                align-items: flex-start;
                justify-content: space-between;
                gap: 0.75rem;
            }
            .page-bar h1 {
                margin: 0;
                font-size: clamp(1.45rem, 3vw, 1.85rem);
                font-weight: 800;
                letter-spacing: -0.02em;
            }
            .page-bar .sub {
                margin: 0.4rem 0 0;
                font-size: 0.9rem;
                line-height: 1.45;
                opacity: 0.88;
                max-width: 36rem;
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
                max-width: 56rem;
                margin: 0 auto;
                background: var(--welcome-surface);
                padding: 1.35rem 1.4rem 1.75rem;
                border-radius: 1.25rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 35%, transparent);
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
            .meta-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(9.5rem, 1fr));
                gap: 0.65rem 1rem;
                margin: 0 0 0.85rem;
            }
            .meta-grid dt {
                margin: 0;
                font-size: 0.7rem;
                font-weight: 700;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                opacity: 0.65;
            }
            .meta-grid dd {
                margin: 0.15rem 0 0;
                font-size: 0.95rem;
                font-weight: 600;
                word-break: break-word;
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
                background: rgba(0, 0, 0, 0.22);
                border-radius: 0.75rem;
                border: 1px solid color-mix(in srgb, var(--brand-green) 25%, transparent);
            }
            .cava-hint {
                margin: 0.55rem 0 0;
                font-size: 0.8rem;
                opacity: 0.72;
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
        </style>
    </head>
    <body>
        @include('partials.logo-institucional')
        <div class="page-bar">
            <div>
                <h1>Historial del producto</h1>
                <p class="sub">Consulta el recorrido de un código: ingreso, días en cava y salida (despacho, desposte o decomiso).</p>
            </div>
            <a class="link-menu" href="{{ route('menu') }}">← Menú</a>
        </div>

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
                @endphp
                <article class="ficha">
                    <h2 class="ficha-code">{{ $r['id_producto'] }}</h2>
                    <span class="estado {{ $estadoClass }}">{{ $r['estado_label'] }}</span>
                    <div class="chips">
                        @if ($r['es_adicional']) <span class="chip">ADI.</span> @endif
                        @if ($r['es_salida']) <span class="chip">SAL.</span> @endif
                        @if ($r['es_devolucion']) <span class="chip chip--dev">Devolución</span> @endif
                    </div>
                    <dl class="meta-grid">
                        <div>
                            <dt>Propietario</dt>
                            <dd>{{ $r['propietario'] !== '' ? $r['propietario'] : '—' }}</dd>
                        </div>
                        <div>
                            <dt>Destino</dt>
                            <dd>{{ $r['destino'] !== '' ? $r['destino'] : '—' }}</dd>
                        </div>
                        <div>
                            <dt>Fecha registro</dt>
                            <dd>{{ $r['fecha_registro'] ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt>Días en cava</dt>
                            <dd>{{ $r['dias_en_cava_texto'] }}</dd>
                        </div>
                        <div>
                            <dt>Vida útil</dt>
                            <dd>{{ $r['vida_util_texto'] }}</dd>
                        </div>
                        <div>
                            <dt>Vencimiento</dt>
                            <dd>{{ $r['fecha_vencimiento'] }}</dd>
                        </div>
                        <div>
                            <dt>Salida</dt>
                            <dd>{{ $r['despachado_at'] ?? 'Aún en stock' }}</dd>
                        </div>
                    </dl>
                    <div class="links">
                        @if (! empty($r['pdf_url']) && $canEntrega)
                            <a href="{{ $r['pdf_url'] }}" target="_blank" rel="noopener">PDF conformidad</a>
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
                                    · <a href="{{ $ev['url'] }}">Detalle</a>
                                @endif
                                @if (! empty($ev['pdf_url']) && $canEntrega)
                                    · <a href="{{ $ev['pdf_url'] }}" target="_blank" rel="noopener">PDF</a>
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
                        <p class="cava-hint" id="cava-hint"></p>
                    @endif
                </div>
            @endif
        </section>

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
                @endphp
                var serie = @json($serieCavaJson);
                var enStock = @json($enStockCava);
                var svg = document.getElementById('cava-chart');
                var hint = document.getElementById('cava-hint');
                if (!svg || !serie || !serie.length) return;

                var n = serie.length;
                var slot = n <= 8 ? 72 : (n <= 16 ? 52 : 40);
                var pad = { t: 28, r: 24, b: 78, l: 48 };
                var W = Math.max(720, pad.l + pad.r + Math.max(1, n) * slot);
                var H = 280;
                svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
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

                // Eje Y: conteo de días en cava
                var yTicks = Math.min(maxY, 8);
                for (var g = 0; g <= yTicks; g++) {
                    var val = Math.round((maxY * g) / yTicks);
                    var gy = yAt(val);
                    svg.appendChild(el('line', {
                        x1: pad.l, y1: gy, x2: W - pad.r, y2: gy,
                        stroke: 'rgba(124,232,173,0.16)', 'stroke-width': '1'
                    }));
                    var lab = el('text', {
                        x: pad.l - 8, y: gy + 4,
                        fill: 'rgba(244,255,250,0.55)',
                        'font-size': '11', 'text-anchor': 'end'
                    });
                    lab.textContent = String(val);
                    svg.appendChild(lab);
                }
                var yTitle = el('text', {
                    x: 14, y: pad.t + innerH / 2,
                    fill: 'rgba(244,255,250,0.45)',
                    'font-size': '10',
                    'text-anchor': 'middle',
                    transform: 'rotate(-90 14 ' + (pad.t + innerH / 2) + ')'
                });
                yTitle.textContent = 'Días en cava';
                svg.appendChild(yTitle);

                var d = '';
                serie.forEach(function (p, i) {
                    var x = xAt(i), y = yAt(p.dias_en_cava);
                    d += (i === 0 ? 'M' : 'L') + x + ' ' + y + ' ';
                });
                svg.appendChild(el('path', {
                    d: d.trim(),
                    fill: 'none',
                    stroke: '#7ce8ad',
                    'stroke-width': '2.5',
                    'stroke-linejoin': 'round',
                    'stroke-linecap': 'round'
                }));

                // Un punto + etiqueta X por cada día en existencia
                var rotar = n > 10;
                serie.forEach(function (p, i) {
                    var x = xAt(i);
                    var y = yAt(p.dias_en_cava);
                    var esPrimero = i === 0;
                    var esUltimo = i === n - 1;
                    svg.appendChild(el('circle', {
                        cx: x, cy: y,
                        r: esUltimo ? 5 : (esPrimero ? 4.5 : 3.5),
                        fill: esUltimo ? '#7ce8ad' : (esPrimero ? '#f9dff8' : '#9fd9c0')
                    }));
                    var tick = el('line', {
                        x1: x, y1: pad.t + innerH,
                        x2: x, y2: pad.t + innerH + 6,
                        stroke: 'rgba(244,255,250,0.35)', 'stroke-width': '1'
                    });
                    svg.appendChild(tick);
                    var tx = el('text', {
                        x: x,
                        y: pad.t + innerH + (rotar ? 14 : 20),
                        fill: 'rgba(244,255,250,0.78)',
                        'font-size': n > 18 ? '9' : '11',
                        'text-anchor': rotar ? 'end' : 'middle'
                    });
                    if (rotar) {
                        tx.setAttribute('transform', 'rotate(-48 ' + x + ' ' + (pad.t + innerH + 14) + ')');
                    }
                    tx.textContent = etiquetaX(p);
                    svg.appendChild(tx);
                });

                var first = serie[0];
                var last = serie[serie.length - 1];
                if (hint) {
                    var desde = (first.dia_nombre || '') + ' ' + (first.fecha || '');
                    var hasta = (last.dia_nombre || '') + ' ' + (last.fecha || '');
                    hint.textContent =
                        'Cada punto es un día en existencia. X: día calendario · Y: días acumulados en cava. ' +
                        'Desde ' + desde.trim() + ' hasta ' + hasta.trim() +
                        ': ' + last.dias_en_cava + ' día(s)' +
                        (enStock ? ' (aún en stock).' : ' al salir.');
                }
            })();
        </script>
    </body>
</html>

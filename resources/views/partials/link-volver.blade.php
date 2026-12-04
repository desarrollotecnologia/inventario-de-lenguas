{{-- Enlace contextual a la pantalla anterior (p. ej. Dashboard → Inventario → Volver). --}}
@php
    $curr = url()->current();
    $prev = url()->previous();
    $appRoot = rtrim((string) url('/'), '/');
    $sameOrigin = is_string($prev)
        && $prev !== ''
        && (
            str_starts_with($prev, $appRoot.'/')
            || $prev === $appRoot
        );
    $safePrev = $sameOrigin
        && $prev !== $curr
        && ! str_contains($prev, '/login')
        && ! str_contains($prev, '/logout')
        && ! str_contains($prev, '/cambiar-contrasena');

    $volverHref = $safePrev ? $prev : null;
    $volverLabel = '← Volver';
    $path = $volverHref ? (string) (parse_url($volverHref, PHP_URL_PATH) ?? '') : '';

    if ($path !== '') {
        if (str_contains($path, '/dashboard')) {
            $volverLabel = '← Dashboard';
        } elseif ($path === '/menu' || str_ends_with($path, '/menu')) {
            // Ya suele existir el botón Menú; no duplicar.
            $volverHref = null;
        } elseif (str_contains($path, '/inventario-de-lenguas/devoluciones')) {
            $volverLabel = '← Devoluciones';
        } elseif (str_contains($path, '/inventario-de-lenguas')) {
            $volverLabel = '← Inventario';
        } elseif (str_contains($path, '/despacho-de-lenguas')) {
            $volverLabel = '← Despacho';
        } elseif (str_contains($path, '/entrega-de-conformidad')) {
            $volverLabel = '← Conformidad';
        } elseif (str_contains($path, '/decomisos')) {
            $volverLabel = '← Decomisos';
        } elseif (str_contains($path, '/cambios-de-destinos')) {
            $volverLabel = '← Destinos';
        }
    }
@endphp
@if ($volverHref)
    <a class="link-menu" href="{{ $volverHref }}" title="Regresar a la pantalla anterior">{{ $volverLabel }}</a>
@else
    <a
        class="link-menu"
        href="{{ route('menu') }}"
        title="Regresar a la pantalla anterior"
        onclick="if (window.history.length > 1) { history.back(); return false; }"
    >← Volver</a>
@endif

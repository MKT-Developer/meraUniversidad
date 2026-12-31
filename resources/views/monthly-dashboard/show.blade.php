{{-- Tablero del dashboard mensual (docs/funcionalidades/dashboard-mensual.md §2). Página propia, sin el
     menú del panel: es el mismo tablero que verá cada destinatario. Los datos llegan del servidor ya
     filtrados (data-url); aquí no hay datos de personas. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $view->title }} · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/monthly-dashboard.css', 'resources/js/monthly-dashboard.js'])
</head>
<body>
    <header class="md-top">
        <img src="{{ asset('images/logo-mera-university-email.png') }}" alt="Mera Universidad" onerror="this.remove()">
        <span class="md-spacer"></span>
        @if (! isset($dataUrl))
        @auth
        <a class="md-back" href="{{ route('monthly-dashboard.index', $report ? ['corte' => $report->slug] : []) }}">← Volver al panel</a>
        @endauth
        @endif
    </header>

    <main id="md-app"
          data-url="{{ $report ? ($dataUrl ?? route('monthly-dashboard.data', ['dashboardView' => $view, 'corte' => $report->slug])) : '' }}"
          data-preview='@json($previewViews->map->only(['slug', 'title'])->values())'>
        <div class="md-ttl">
            <h1>{{ $view->title }}</h1>
            <span>{{ $report ? 'Corte del '.$report->cut_date->format('d/m/Y') : 'Sin cortes cargados' }}@if ($view->isInternal()) · Uso interno de Capacitación, no reenviar @endif</span>
        </div>
        @if ($report === null)
        <p class="md-empty">Todavía no hay cortes cargados en el Seguimiento anual.</p>
        @else
        <div class="md-selectors" id="md-selectors" hidden></div>
        <p class="md-loading" id="md-loading">Cargando el tablero…</p>
        <nav class="md-tabs" id="md-tabs" role="tablist" aria-label="Secciones del reporte" hidden></nav>
        <section id="md-panel" aria-live="polite"></section>
        @endif
    </main>
</body>
</html>

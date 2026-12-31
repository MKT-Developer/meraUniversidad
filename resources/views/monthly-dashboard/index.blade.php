@extends('layouts.app')

@section('title', 'Dashboard mensual')

@section('content')
@include('partials.page-header', [
    'title' => 'Dashboard mensual',
    'subtitle' => 'Un solo tablero por mes: cada localidad y cada área de Corporativo con su propio reporte.',
])

<div class="card mera-table-card">
    <div class="card-body">
        @if ($report === null)
        <div class="mera-empty-state">
            <i class="fas fa-chart-pie" aria-hidden="true"></i>
            <strong>Todavía no hay cortes</strong>
            <span>El dashboard usa el corte del <a href="{{ route('progress.index') }}">Seguimiento anual</a>: sube ahí el Reporte de personal y el de progreso del mes.</span>
        </div>
        @elseif ($views->isEmpty())
        <div class="mera-empty-state">
            <i class="fas fa-th-list" aria-hidden="true"></i>
            <strong>Faltan las vistas</strong>
            <span>Se crean con la configuración de Capacitación (<code>php artisan db:seed --class=DashboardViewsSeeder</code>).</span>
        </div>
        @else
        <div class="alert alert-info small mb-3">
            Cada localidad y área tiene su propio enlace: ábrelo sin iniciar sesión, siempre con el corte más reciente.
            Muestra nombres y avance de su gente, sin calificaciones individuales. Si un enlace se reenvía de más, renuévalo o revócalo.
        </div>
        @if (session('dashboard_link'))
        <div class="alert alert-success d-flex flex-wrap align-items-center gap-2 small">
            <code class="mera-public-url">{{ session('dashboard_link') }}</code>
            <button type="button" class="btn btn-sm mera-btn-ghost" data-copy="{{ session('dashboard_link') }}"><i class="fas fa-copy" aria-hidden="true"></i> <span data-copy-label>Copiar enlace</span></button>
        </div>
        @endif
        <form method="get" class="d-flex flex-wrap align-items-end gap-2 mb-3" data-auto-submit>
            <div>
                <label for="corte" class="form-label small mb-1">Corte</label>
                <select id="corte" name="corte" class="form-select form-select-sm">
                    @foreach ($reports as $r)
                    <option value="{{ $r->slug }}" @selected($r->id === $report->id)>{{ $r->cut_date->format('d/m/Y') }} · {{ $r->title }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button class="btn btn-sm btn-outline-secondary">Ver</button></noscript>
        </form>

        <div class="table-responsive">
            <table class="table mera-table mera-table-stack table-hover mb-0">
                <thead>
                    <tr>
                        <th scope="col">Vista</th>
                        <th scope="col">Tipo</th>
                        <th scope="col">Quién la recibe</th>
                        <th scope="col">Enlace</th>
                        <th scope="col" class="text-center mera-col-actions">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($views as $view)
                    <tr>
                        <td data-label="Vista"><a href="{{ route('monthly-dashboard.show', ['dashboardView' => $view, 'corte' => $report->slug]) }}" class="user-name">{{ $view->title }}</a></td>
                        <td data-label="Tipo">{{ ['interna' => 'Interna', 'localidad' => 'Localidad', 'area' => 'Área de Corporativo'][$view->type] ?? $view->type }}</td>
                        <td data-label="Quién la recibe">{{ $view->recipient ?? '—' }}</td>
                        <td data-label="Enlace">
                            @if ($view->isInternal())
                            <span class="text-muted small">Solo con sesión</span>
                            @elseif ($view->hasActiveLink())
                            <span class="mera-status mera-status-on"><i class="fas fa-circle" aria-hidden="true"></i> Activo</span>
                            <small class="text-muted d-block">{{ $view->visits }} {{ $view->visits === 1 ? 'visita' : 'visitas' }}@if ($view->last_visited_at) · última {{ $view->last_visited_at->timezone(config('mera.display_timezone'))->format('d/m/Y H:i') }}@endif</small>
                            @elseif ($view->revoked_at)
                            <span class="mera-status mera-status-off"><i class="fas fa-circle" aria-hidden="true"></i> Revocado</span>
                            @else
                            <span class="text-muted small">Sin enlace</span>
                            @endif
                        </td>
                        <td data-label="Acciones" class="text-center mera-col-actions">
                            <div class="d-inline-flex flex-wrap justify-content-center gap-1">
                                <a href="{{ route('monthly-dashboard.show', ['dashboardView' => $view, 'corte' => $report->slug]) }}" class="mera-action-btn mera-edit-btn" title="Ver" aria-label="Ver {{ $view->title }}">
                                    <i class="fa fa-eye" aria-hidden="true"></i>
                                </a>
                                @unless ($view->isInternal())
                                @if ($view->hasActiveLink())
                                <button type="button" class="mera-action-btn mera-edit-btn" data-copy="{{ $view->sharedUrl() }}" title="Copiar enlace" aria-label="Copiar el enlace de {{ $view->title }}">
                                    <i class="fas fa-copy" aria-hidden="true"></i><span class="visually-hidden" data-copy-label>Copiar enlace</span>
                                </button>
                                @endif
                                <form method="POST" action="{{ route('monthly-dashboard.link.renew', $view) }}" class="d-inline"
                                    @if ($view->hasActiveLink()) data-confirm="¿Renovar el enlace?" data-confirm-strong="{{ $view->title }}" data-confirm-tone="info"
                                    data-confirm-detail="Se crea uno nuevo y el anterior deja de abrir: hay que volver a enviarlo." data-confirm-button="Renovar" @endif>
                                    @csrf
                                    <button type="submit" class="mera-action-btn mera-edit-btn" title="{{ $view->hasActiveLink() ? 'Renovar enlace' : 'Crear enlace' }}" aria-label="{{ $view->hasActiveLink() ? 'Renovar' : 'Crear' }} el enlace de {{ $view->title }}">
                                        <i class="fas {{ $view->hasActiveLink() ? 'fa-sync-alt' : 'fa-link' }}" aria-hidden="true"></i>
                                    </button>
                                </form>
                                @if ($view->hasActiveLink())
                                <form method="POST" action="{{ route('monthly-dashboard.link.revoke', $view) }}" class="d-inline"
                                    data-confirm="¿Revocar el enlace?" data-confirm-strong="{{ $view->title }}" data-confirm-tone="danger"
                                    data-confirm-detail="Quien lo tenga verá «no encontrado». Puedes crear otro cuando quieras." data-confirm-button="Revocar">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="mera-action-btn mera-delete-btn" title="Revocar enlace" aria-label="Revocar el enlace de {{ $view->title }}">
                                        <i class="fas fa-ban" aria-hidden="true"></i>
                                    </button>
                                </form>
                                @endif
                                @endunless
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $views->links() }}</div>
        @endif
    </div>
</div>
@endsection

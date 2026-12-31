<?php

namespace App\Http\Controllers;

use App\Models\DashboardView;
use App\Models\ProgressReport;
use App\Services\Dashboard\DashboardData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard mensual de capacitación (docs/funcionalidades/dashboard-mensual.md): vistas con sesión para
 * Capacitación (super admin y admin) y enlace propio sin sesión para cada vista que se envía (§6, DM-10).
 */
class MonthlyDashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('monthly-dashboard.index', [
            'report' => $this->report($request),
            'reports' => ProgressReport::orderByDesc('cut_date')->orderByDesc('id')->get(['id', 'slug', 'title', 'cut_date']),
            'views' => DashboardView::orderBy('sort')->paginate(config('mera.per_page', 12))->withQueryString(),
        ]);
    }

    public function show(Request $request, DashboardView $dashboardView): View
    {
        return view('monthly-dashboard.show', [
            'view' => $dashboardView,
            'report' => $this->report($request),
            'previewViews' => $dashboardView->slug === 'maestro'
                ? DashboardView::where('type', '!=', DashboardView::TYPE_INTERNAL)->orderBy('sort')->get(['slug', 'title'])
                : collect(),
        ]);
    }

    /**
     * Datos de una vista. Maestro: ?localidad=&area= filtran; ?ver_como=<slug> devuelve exactamente lo que
     * recibe esa vista (sin calificaciones individuales). Corporativo interna: ?area=.
     */
    public function data(Request $request, DashboardView $dashboardView): JsonResponse
    {
        $report = $this->report($request);
        abort_if($report === null, 404, 'Todavía no hay cortes cargados.');

        $data = new DashboardData($report);

        if ($dashboardView->slug === 'maestro' && $request->filled('ver_como')) {
            $target = DashboardView::where('slug', $request->string('ver_como'))->where('type', '!=', DashboardView::TYPE_INTERNAL)->firstOrFail();
            $payload = $data->forView($target);
            $payload['view'] = $this->viewInfo($target);

            return $this->json($payload);
        }

        $locality = $dashboardView->locality ?? ($dashboardView->slug === 'maestro' ? $request->string('localidad')->trim()->value() ?: null : null);
        $area = $dashboardView->area ?? ($locality !== null ? $request->string('area')->trim()->value() ?: null : null);

        $payload = $data->payload($locality, $area, $dashboardView->isInternal());
        $payload['view'] = $this->viewInfo($dashboardView);

        return $this->json($payload);
    }

    /**
     * Enlace sin sesión (§6): la vista de una localidad o área con el corte más reciente. Lleva nombres y
     * avance por persona (excepción a §8 aprobada por Jesús el 2026-12-30), sin calificaciones individuales,
     * revocable y con registro de visitas. Token desconocido, revocado o de vista interna → 404.
     */
    public function shared(string $token): Response
    {
        $view = DashboardView::findByActiveToken($token);
        abort_if($view === null, 404);
        $view->recordVisit();

        return response()->view('monthly-dashboard.show', [
            'view' => $view,
            'report' => $this->report(new Request()),
            'previewViews' => collect(),
            'dataUrl' => route('monthly-dashboard.shared.data', $token),
        ])->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store, private');
    }

    public function sharedData(string $token): JsonResponse
    {
        $view = DashboardView::findByActiveToken($token);
        $report = $this->report(new Request());
        abort_if($view === null || $report === null, 404);

        $payload = (new DashboardData($report))->forView($view);
        $payload['view'] = $this->viewInfo($view);

        return $this->json($payload);
    }

    /** Crea el enlace o lo renueva: el anterior deja de abrir. */
    public function renewLink(Request $request, DashboardView $dashboardView): RedirectResponse
    {
        abort_if($dashboardView->isInternal(), 404);
        $renewed = $dashboardView->token !== null;
        $token = $dashboardView->renewToken();

        activity('dashboard-mensual')->causedBy($request->user())->performedOn($dashboardView)
            ->log($renewed ? 'Renovó el enlace del dashboard mensual' : 'Creó el enlace del dashboard mensual');

        return back()->with('success', ($renewed ? 'Enlace renovado: el anterior ya no abre. ' : 'Enlace listo. ')
            ."Cópialo desde la lista para «{$dashboardView->title}».")->with('dashboard_link', route('monthly-dashboard.shared', $token));
    }

    public function revokeLink(Request $request, DashboardView $dashboardView): RedirectResponse
    {
        abort_unless($dashboardView->hasActiveLink(), 404);
        $dashboardView->revoke();

        activity('dashboard-mensual')->causedBy($request->user())->performedOn($dashboardView)
            ->log('Revocó el enlace del dashboard mensual');

        return back()->with('success', "Enlace de «{$dashboardView->title}» revocado: quien lo tenga verá «no encontrado».");
    }

    private function viewInfo(DashboardView $view): array
    {
        return $view->only(['slug', 'type', 'title', 'locality', 'area', 'tabs', 'selectors']);
    }

    private function json(array $payload): JsonResponse
    {
        return response()->json($payload)->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /** Corte elegido (?corte=<slug>) o el más reciente. */
    private function report(Request $request): ?ProgressReport
    {
        $query = ProgressReport::query();

        return $request->filled('corte')
            ? $query->where('slug', $request->string('corte'))->firstOrFail()
            : $query->orderByDesc('cut_date')->orderByDesc('id')->first();
    }
}

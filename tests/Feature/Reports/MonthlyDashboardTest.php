<?php

namespace Tests\Feature\Reports;

use App\Models\CatalogCourse;
use App\Models\DashboardView;
use App\Models\ProgressReport;
use App\Models\User;
use Database\Seeders\DashboardViewsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** DM-05 y DM-06 (docs/funcionalidades/dashboard-mensual.md §2 y §6): vistas con sesión y datos filtrados. */
class MonthlyDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private ProgressReport $report;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Role::findOrCreate(User::ROLE_ADMIN, 'web');
        $this->admin = tap(User::factory()->create())->assignRole(User::ROLE_ADMIN);
        $this->seed(DashboardViewsSeeder::class);

        CatalogCourse::create(['code' => 'NRM-HIG-002-EL-26', 'route' => 'NRM', 'sub' => 'HIG', 'number' => 2, 'modality' => 'EL', 'year' => 2026,
            'title' => 'Higiene', 'short_title' => 'Higiene', 'hours' => 2, 'topic' => 4, 'all_staff' => true]);
        $this->report = ProgressReport::create(['title' => 'Noviembre', 'cut_date' => '2026-11-17']);

        foreach ([['1', 'Veracruz', 'Restaurante A', null, 95], ['2', 'Tijuana', 'Sala Uno', null, 70], ['3', 'Corporativo', 'Oficina', 'Sistemas', null]] as [$num, $loc, $center, $dep, $grade]) {
            $id = DB::table('progress_report_people')->insertGetId(['progress_report_id' => $this->report->id, 'employee_number' => $num,
                'full_name' => "Persona $num", 'locality' => $loc, 'work_center' => $center, 'area' => 'Otro', 'position' => 'Puesto', 'department' => $dep]);
            DB::table('progress_report_items')->insert(['progress_report_id' => $this->report->id, 'progress_report_person_id' => $id,
                'platform_code' => 'NRM-HIG-002-EL-26', 'course_code' => 'NRM-HIG-002-EL-26', 'year' => 2026,
                'progress' => $grade === null ? 0.5 : 1, 'grade' => $grade, 'hours' => 2, 'status' => 1]);
        }
    }

    public function test_el_seeder_crea_las_42_vistas_y_no_toca_los_enlaces(): void
    {
        $this->assertSame(42, DashboardView::count());
        $this->assertEquals(['interna' => 2, 'localidad' => 22, 'area' => 18], DashboardView::query()->selectRaw('type, count(*) c')->groupBy('type')->pluck('c', 'type')->map(fn ($c) => (int) $c)->all());

        $view = DashboardView::firstWhere('slug', 'veracruz');
        $token = $view->renewToken();
        $this->seed(DashboardViewsSeeder::class);

        $this->assertSame(42, DashboardView::count());
        $this->assertSame($token, $view->fresh()->token);
        $this->assertNotNull(DashboardView::firstWhere('slug', 'corporativo-recursos-humanos'));
        $this->assertNotNull(DashboardView::firstWhere('slug', 'corporativo-interna'));
    }

    public function test_solo_capacitacion_con_sesion_ve_el_dashboard(): void
    {
        $this->get(route('monthly-dashboard.index'))->assertRedirect();
        $this->get(route('monthly-dashboard.data', 'maestro'))->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('monthly-dashboard.data', 'maestro'))->assertForbidden();

        // Paginado estándar de 12: el maestro en la primera página, Veracruz (lugar 24) en la segunda.
        $this->actingAs($this->admin)->get(route('monthly-dashboard.index'))->assertOk()->assertSee('Dashboard maestro')->assertDontSee('Capacitación · Veracruz');
        $this->actingAs($this->admin)->get(route('monthly-dashboard.index', ['page' => 2]))->assertOk()->assertSee('Capacitación · Veracruz');
        $this->actingAs($this->admin)->get(route('monthly-dashboard.show', 'maestro'))->assertOk()
            ->assertSee('Dashboard maestro')->assertDontSee('Persona 1');   // la página no trae datos de personas
    }

    public function test_el_maestro_filtra_y_ver_como_entrega_lo_mismo_que_el_destinatario(): void
    {
        $this->actingAs($this->admin);

        $all = $this->getJson(route('monthly-dashboard.data', 'maestro'))->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->json();
        $this->assertCount(3, $all['persons']);
        $this->assertTrue($all['internal']);

        $vera = $this->getJson(route('monthly-dashboard.data', ['dashboardView' => 'maestro', 'localidad' => 'Veracruz']))->json();
        $this->assertSame(['Persona 1'], array_column($vera['persons'], 'name'));
        $this->assertSame(['c', 95], $vera['persons'][0]['courses']['0']);

        $preview = $this->getJson(route('monthly-dashboard.data', ['dashboardView' => 'maestro', 'ver_como' => 'veracruz']))->json();
        $this->assertFalse($preview['internal']);
        $this->assertSame('veracruz', $preview['view']['slug']);
        $this->assertSame(['c'], $preview['persons'][0]['courses']['0']);   // sin calificación individual
        $this->assertSame($preview, $this->getJson(route('monthly-dashboard.data', 'veracruz'))->json());
    }

    public function test_una_vista_de_area_solo_trae_su_area(): void
    {
        $data = $this->actingAs($this->admin)->getJson(route('monthly-dashboard.data', 'corporativo-sistemas'))->json();

        $this->assertSame(['Persona 3'], array_column($data['persons'], 'name'));
        $this->assertSame('Sistemas', $data['filter']['area']);
        // Una vista de localidad no puede pedir otra localidad por parámetro.
        $vera = $this->getJson(route('monthly-dashboard.data', ['dashboardView' => 'veracruz', 'localidad' => 'Tijuana']))->json();
        $this->assertSame(['Persona 1'], array_column($vera['persons'], 'name'));
    }

    /** DM-10: enlace sin sesión con nombres, sin calificaciones, revocable y con registro de visitas. */
    public function test_el_enlace_abre_sin_sesion_solo_su_vista_y_cuenta_visitas(): void
    {
        $view = DashboardView::firstWhere('slug', 'veracruz');
        $token = $view->renewToken();

        $this->get(route('monthly-dashboard.shared', $token))->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertSee('Capacitación · Veracruz')->assertDontSee('Volver al panel');
        $this->assertSame(1, $view->fresh()->visits);
        $this->assertNotNull($view->fresh()->last_visited_at);

        $data = $this->getJson(route('monthly-dashboard.shared.data', $token))->assertOk()->json();
        $this->assertSame(['Persona 1'], array_column($data['persons'], 'name'));
        $this->assertSame([[['c']]], array_map('array_values', array_map(fn ($p) => (array) $p['courses'], $data['persons'])));  // sin calificación
        $this->assertFalse($data['internal']);
        $this->assertNull($data['activity']);
        $this->assertSame(1, $view->fresh()->visits);  // los datos no cuentan como visita
    }

    public function test_enlace_revocado_renovado_o_invalido_da_404(): void
    {
        $view = DashboardView::firstWhere('slug', 'veracruz');
        $old = $view->renewToken();
        $new = $view->renewToken();

        $this->get(route('monthly-dashboard.shared', $old))->assertNotFound();
        $this->get(route('monthly-dashboard.shared', $new))->assertOk();

        $view->revoke();
        $this->get(route('monthly-dashboard.shared', $new))->assertNotFound();
        $this->getJson(route('monthly-dashboard.shared.data', $new))->assertNotFound();
        $this->get('/tablero/'.str_repeat('a', 64))->assertNotFound();
        $this->get('/tablero/corto')->assertNotFound();

        // Las vistas internas nunca tienen enlace, aunque alguien escriba un token en la base.
        DashboardView::where('slug', 'maestro')->update(['token' => str_repeat('b', 64)]);
        $this->get('/tablero/'.str_repeat('b', 64))->assertNotFound();
    }

    public function test_capacitacion_crea_renueva_y_revoca_desde_el_panel(): void
    {
        $view = DashboardView::firstWhere('slug', 'veracruz');

        $this->post(route('monthly-dashboard.link.renew', $view))->assertRedirect(route('login'));
        $this->actingAs($this->admin)->post(route('monthly-dashboard.link.renew', $view))->assertRedirect()->assertSessionHas('dashboard_link');
        $first = $view->fresh()->token;
        $this->assertSame(64, strlen($first));

        $this->actingAs($this->admin)->get(route('monthly-dashboard.index', ['page' => 2]))->assertOk()
            ->assertSee(route('monthly-dashboard.shared', $first))->assertSee('Activo');

        $this->actingAs($this->admin)->post(route('monthly-dashboard.link.renew', $view))->assertRedirect();
        $this->assertNotSame($first, $view->fresh()->token);

        $this->actingAs($this->admin)->delete(route('monthly-dashboard.link.revoke', $view))->assertRedirect();
        $this->assertNotNull($view->fresh()->revoked_at);
        $this->actingAs($this->admin)->delete(route('monthly-dashboard.link.revoke', $view))->assertNotFound();

        $this->actingAs($this->admin)->post(route('monthly-dashboard.link.renew', DashboardView::firstWhere('slug', 'maestro')))->assertNotFound();
        $this->assertDatabaseHas('activity_log', ['log_name' => 'dashboard-mensual', 'description' => 'Revocó el enlace del dashboard mensual']);
    }

    public function test_apagar_todo_lo_compartido_revoca_los_enlaces(): void
    {
        $token = DashboardView::firstWhere('slug', 'veracruz')->renewToken();

        $this->assertSame(1, \App\Support\TestEnvironment::sharedCounts()['reports']);
        \App\Support\TestEnvironment::unshareAll();

        $this->get(route('monthly-dashboard.shared', $token))->assertNotFound();
        $this->assertSame(0, \App\Support\TestEnvironment::sharedCounts()['reports']);
    }
}

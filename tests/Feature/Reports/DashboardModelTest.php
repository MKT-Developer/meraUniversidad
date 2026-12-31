<?php

namespace Tests\Feature\Reports;

use App\Models\DashboardView;
use App\Models\PositionPriority;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** DM-02 (docs/funcionalidades/dashboard-mensual.md §8): esquema y enlaces de las vistas. */
class DashboardModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_las_migraciones_agregan_las_columnas_del_dashboard(): void
    {
        $this->assertTrue(Schema::hasColumns('progress_report_people', ['department', 'level', 'leader_rank']));
        $this->assertTrue(Schema::hasColumns('course_catalog', ['topic', 'all_staff']));
        $this->assertTrue(Schema::hasTable('position_priorities'));
        $this->assertTrue(Schema::hasTable('dashboard_views'));
    }

    public function test_renovar_el_enlace_invalida_el_anterior(): void
    {
        $view = $this->localityView();

        $first = $view->renewToken();
        $this->assertSame(64, strlen($first));
        $this->assertTrue($view->fresh()->hasActiveLink());

        $second = $view->renewToken();
        $this->assertNotSame($first, $second);
        $this->assertNull(DashboardView::findByActiveToken($first));
        $this->assertTrue(DashboardView::findByActiveToken($second)->is($view));
    }

    public function test_un_enlace_revocado_no_abre_la_vista(): void
    {
        $view = $this->localityView();
        $token = $view->renewToken();

        $view->revoke();

        $this->assertNull(DashboardView::findByActiveToken($token));
        $this->assertFalse($view->fresh()->hasActiveLink());
    }

    public function test_las_vistas_internas_no_tienen_enlace(): void
    {
        $view = DashboardView::create([
            'slug' => 'maestro', 'type' => DashboardView::TYPE_INTERNAL, 'title' => 'Maestro', 'tabs' => ['ranking'],
        ]);

        $this->expectException(\LogicException::class);
        $view->renewToken();
    }

    public function test_el_token_no_se_asigna_en_masa_ni_se_serializa(): void
    {
        $view = DashboardView::create([
            'slug' => 'x', 'type' => DashboardView::TYPE_AREA, 'title' => 'X', 'tabs' => [], 'token' => str_repeat('a', 64),
        ]);

        $this->assertNull($view->fresh()->token);
        $view->renewToken();
        $this->assertArrayNotHasKey('token', $view->fresh()->toArray());
    }

    public function test_la_visita_suma_en_la_bitacora(): void
    {
        $view = $this->localityView();
        $view->recordVisit();
        $view->recordVisit();

        $this->assertSame(2, $view->fresh()->visits);
        $this->assertNotNull($view->fresh()->last_visited_at);
    }

    public function test_prioridad_por_puesto_es_unica(): void
    {
        PositionPriority::create(['position' => 'Gerente General', 'level' => PositionPriority::LEVEL_MANAGEMENT, 'rank' => 1]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        PositionPriority::create(['position' => 'Gerente General', 'level' => 1, 'rank' => 2]);
    }

    private function localityView(): DashboardView
    {
        return DashboardView::create([
            'slug' => 'localidad-prueba', 'type' => DashboardView::TYPE_LOCALITY, 'title' => 'Capacitación · Prueba',
            'locality' => 'Prueba', 'tabs' => ['ranking', 'resumen', 'cursos', 'personas', 'riesgo'],
        ]);
    }
}

<?php

namespace Tests\Feature\Reports;

use App\Models\CatalogCourse;
use App\Models\ProgressReport;
use App\Services\Dashboard\DashboardData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** DM-04 (docs/funcionalidades/dashboard-mensual.md §3 y §6) con datos sintéticos. */
class DashboardDataTest extends TestCase
{
    use RefreshDatabase;

    private ProgressReport $report;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            ['NRM-HIG-002-EL-26', 4, true, 2],   // común, normativo
            ['NEG-CUL-002-EL-26', 5, true, 1],   // común, negocio
            ['CMP-LID-003-BL-26', 6, false, 1],  // opcional
        ] as [$code, $topic, $common, $hours]) {
            $parts = explode('-', $code);
            CatalogCourse::create(['code' => $code, 'route' => $parts[0], 'sub' => $parts[1], 'number' => (int) $parts[2], 'modality' => $parts[3],
                'year' => 2026, 'title' => "Curso $code", 'short_title' => "Curso $code", 'hours' => $hours, 'topic' => $topic, 'all_staff' => $common]);
        }

        $this->report = ProgressReport::create(['title' => 'Prueba', 'cut_date' => '2026-11-17']);

        $this->person('1', 'Veracruz', 'Restaurante A', 'Cocinero A', [['NRM-HIG-002-EL-26', 1, 90], ['NEG-CUL-002-EL-26', 1, 85]]);
        $this->person('2', 'Veracruz', 'Restaurante B', 'Mesero', [['NRM-HIG-002-EL-26', 1, null], ['NEG-CUL-002-EL-26', 0, null]]);
        $this->person('3', 'Tijuana', 'Sala Uno', 'Mesero', [['NRM-HIG-002-EL-26', 1, 70], ['NEG-CUL-002-EL-26', 1, 100], ['CMP-LID-003-BL-26', 0.2, null]]);
        $this->person('4', 'Corporativo', 'Oficina', 'Analista', [['NRM-HIG-002-EL-26', 0.5, null]], 'Mera University');
        $this->person('5', 'Corporativo', 'Oficina', 'Director General', [['NRM-HIG-002-EL-26', 0, null]], 'Presidencia');
        $this->person('6', 'Colombia', 'Bogotá', 'Mesero', [['NRM-HIG-002-EL-26', 1, 100]]);
    }

    private function person(string $num, string $locality, string $center, string $position, array $items, ?string $department = null): void
    {
        $id = DB::table('progress_report_people')->insertGetId([
            'progress_report_id' => $this->report->id, 'employee_number' => $num, 'full_name' => "Persona $num",
            'locality' => $locality, 'work_center' => $center, 'area' => 'Otro', 'position' => $position, 'department' => $department,
        ]);

        foreach ($items as [$code, $progress, $grade]) {
            DB::table('progress_report_items')->insert([
                'progress_report_id' => $this->report->id, 'progress_report_person_id' => $id, 'platform_code' => $code, 'course_code' => $code,
                'year' => 2026, 'progress' => $progress, 'grade' => $grade, 'hours' => 0, 'status' => 1,
                'completed_at' => $progress >= 1 ? '2026-10-05' : null,
            ]);
        }
    }

    public function test_ranking_por_localidad_con_los_cursos_comunes(): void
    {
        $ranking = (new DashboardData($this->report))->ranking();

        // Tijuana 2/2, Veracruz 2/4 (Persona 2: falta evaluación y sin iniciar), Corporativo 0/1. Sin Colombia ni el Director General.
        $this->assertSame([
            ['name' => 'Tijuana', 'people' => 1, 'pct' => 1.0],
            ['name' => 'Veracruz', 'people' => 2, 'pct' => 0.5],
            ['name' => 'Corporativo', 'people' => 1, 'pct' => 0.0],
        ], $ranking);
    }

    public function test_una_localidad_recibe_solo_a_su_gente_y_sin_calificaciones(): void
    {
        $data = (new DashboardData($this->report))->payload('Veracruz');

        $this->assertSame(['Persona 1', 'Persona 2'], array_column($data['persons'], 'name'));
        $json = json_encode($data);
        $this->assertStringNotContainsString('Persona 3', $json);
        $this->assertStringNotContainsString('Sala Uno', $json);
        $this->assertSame([['c'], ['c']], array_values((array) $data['persons'][0]['courses']));   // sin calificación en el enlace
        $this->assertNull($data['activity']);
        $this->assertSame([], $data['localities']);
        $this->assertCount(3, $data['ranking']);   // del resto, solo el ranking
    }

    public function test_resumen_con_falta_de_evaluacion_horas_y_riesgo_stps(): void
    {
        $s = (new DashboardData($this->report))->payload('Veracruz')['summary'];

        $this->assertSame(2, $s['people']);
        $this->assertSame(0.5, $s['progress']);
        $this->assertSame(1, $s['people_with_pending']);
        $this->assertSame(1, $s['people_missing_evaluation']);
        $this->assertSame(1, $s['people_all_complete']);
        $this->assertSame(3.0, $s['man_hours']);         // 2 h + 1 h de Persona 1
        $this->assertSame(87.5, $s['avg_grade']);
        $this->assertSame(['people' => 1, 'min' => 29327.5, 'max' => 586550.0], $s['risk']);  // Persona 2: higiene pendiente
        // Las horas por persona (pestañas de grupos y Ritmo) suman igual que las horas-hombre del resumen.
        $persons = (new DashboardData($this->report))->payload('Veracruz')['persons'];
        $this->assertSame($s['man_hours'], array_sum(array_column($persons, 'hours')));
    }

    public function test_el_maestro_ve_todo_con_calificaciones_y_actividad(): void
    {
        $data = (new DashboardData($this->report))->payload(null, null, true);

        $this->assertCount(4, $data['persons']);   // sin Colombia ni el Director General
        $this->assertSame([1 => 'Gerencia y dirección', 2 => 'Mandos medios', 3 => 'Supervisión', 4 => 'Equipo operativo'], $data['levels']);
        $this->assertSame(['Tijuana', 'Veracruz', 'Corporativo'], $data['localities']);
        $this->assertSame([['month' => '2026-10', 'total' => 4, 'localities' => ['Veracruz' => 2, 'Tijuana' => 2]]], $data['activity']);
        $tijuana = collect($data['persons'])->firstWhere('name', 'Persona 3');
        $this->assertContains(['c', 70.0], array_values((array) $tijuana['courses']));
        // El opcional sin terminar no aparece como asignado.
        $this->assertNotContains('CMP-LID-003-BL-26', array_column($data['courses'], 'code'));
    }

    public function test_corporativo_usa_areas_con_uniones(): void
    {
        $data = (new DashboardData($this->report))->payload('Corporativo', 'Recursos Humanos');

        $this->assertSame(['Persona 4'], array_column($data['persons'], 'name'));
        $this->assertSame('Recursos Humanos', $data['persons'][0]['area']);
        $this->assertSame([['name' => 'Recursos Humanos', 'people' => 1, 'pct' => 0.0]], $data['ranking_areas']);
    }
}

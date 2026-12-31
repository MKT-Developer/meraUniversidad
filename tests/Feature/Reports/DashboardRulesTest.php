<?php

namespace Tests\Feature\Reports;

use App\Models\CatalogCourse;
use App\Models\PositionPriority;
use App\Services\Dashboard\DashboardRules;
use App\Services\Reports\FastSheetReader;
use App\Services\Reports\ProgressReportBuilder;
use App\Services\Reports\ReportWorkbookReader;
use DateTime;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsSpreadsheets;
use Tests\TestCase;

/** DM-03 (docs/funcionalidades/dashboard-mensual.md §3 y §4) con datos sintéticos. */
class DashboardRulesTest extends TestCase
{
    use BuildsSpreadsheets, RefreshDatabase;

    private function item(string $num, string $code, float $progress, ?float $grade = null): array
    {
        return ['employee_number' => $num, 'course_code' => $code, 'progress' => $progress, 'grade' => $grade];
    }

    public function test_excluye_localidades_y_al_director_general_de_corporativo(): void
    {
        $rules = new DashboardRules;

        $this->assertTrue($rules->includesPerson(['locality' => 'Veracruz', 'position' => 'Cocinero A']));
        $this->assertTrue($rules->includesPerson(['locality' => 'Panamá', 'position' => 'Mesero']));
        $this->assertTrue($rules->includesPerson(['locality' => 'Corporativo', 'position' => 'Director De Finanzas']));
        $this->assertFalse($rules->includesPerson(['locality' => 'Corporativo', 'position' => 'Director General']));
        $this->assertFalse($rules->includesPerson(['locality' => 'Colombia', 'position' => 'Mesero']));
        $this->assertFalse($rules->includesPerson(['locality' => 'Administración', 'position' => 'Contador']));
        $this->assertFalse($rules->includesPerson(['locality' => '', 'position' => 'Mesero']));
    }

    public function test_solo_cursos_de_2026(): void
    {
        $rules = new DashboardRules;

        $this->assertTrue($rules->includesCourse('NRM-HIG-002-EL-26'));
        $this->assertTrue($rules->includesCourse('NEG-OPE-007-EL-26-MX'));
        $this->assertFalse($rules->includesCourse('NRM-HIG-001-EL-25'));
    }

    public function test_areas_de_corporativo_con_uniones_y_centros_en_localidades(): void
    {
        $rules = new DashboardRules;

        $this->assertSame('Recursos Humanos', $rules->areaOf(['locality' => 'Corporativo', 'department' => 'Mera University']));
        $this->assertSame('Comedor', $rules->areaOf(['locality' => 'Corporativo', 'department' => 'Star Island']));
        $this->assertSame('Sistemas', $rules->areaOf(['locality' => 'Corporativo', 'department' => 'Sistemas']));
        $this->assertSame('Restaurante Uno', $rules->areaOf(['locality' => 'Veracruz', 'department' => 'Cocina', 'work_center' => 'Restaurante Uno']));
    }

    public function test_completo_pide_100_y_evaluacion_salvo_el_curso_sin_evaluacion(): void
    {
        $rules = new DashboardRules;

        $this->assertSame(DashboardRules::COMPLETE, $rules->status($this->item('1', 'NRM-HIG-002-EL-26', 1, 60)));        // reprobado también es completo
        $this->assertSame(DashboardRules::MISSING_EVALUATION, $rules->status($this->item('1', 'NRM-HIG-002-EL-26', 1)));
        $this->assertSame(DashboardRules::COMPLETE, $rules->status($this->item('1', 'NEG-CUL-001-BL-26', 1)));
        $this->assertSame(DashboardRules::IN_PROGRESS, $rules->status($this->item('1', 'NRM-HIG-002-EL-26', 0.4, 90)));
        $this->assertSame(DashboardRules::NOT_STARTED, $rules->status($this->item('1', 'NRM-HIG-002-EL-26', 0)));
    }

    public function test_curso_repetido_toma_el_estado_mas_avanzado_y_el_opcional_no_es_pendiente(): void
    {
        $rules = new DashboardRules;

        $items = $rules->normalize([
            $this->item('1', 'NRM-HIG-002-EL-26', 0.5),
            $this->item('1', 'NRM-HIG-002-EL-26', 1, 90),
            $this->item('1', 'NRM-HIG-002-EL-26', 0),
            $this->item('1', 'CMP-LID-003-BL-26', 0.3),       // opcional sin terminar: fuera
            $this->item('2', 'CMP-LID-003-BL-26', 1, 100),    // opcional terminado: suma
            $this->item('2', 'NRM-HIG-001-EL-25', 1, 100),    // 2025: fuera
        ]);

        $this->assertCount(2, $items);
        $this->assertSame([['1', 'NRM-HIG-002-EL-26', 'completo'], ['2', 'CMP-LID-003-BL-26', 'completo']],
            array_map(fn ($i) => [$i['employee_number'], $i['course_code'], $i['status']], $items));
    }

    public function test_riesgo_stps_en_uma(): void
    {
        $risk = (new DashboardRules)->stpsRisk(2);

        $this->assertSame(['people' => 2, 'min' => 58655.0, 'max' => 1173100.0], $risk);
        $this->assertTrue((new DashboardRules)->isRegulatory(new CatalogCourse(['topic' => 4])));
        $this->assertFalse((new DashboardRules)->isRegulatory(new CatalogCourse(['topic' => 5])));
    }

    public function test_el_corte_guarda_departamento_nivel_y_orden_de_lider(): void
    {
        PositionPriority::create(['position' => 'Gerente General', 'level' => PositionPriority::LEVEL_MANAGEMENT, 'rank' => 1]);

        $headers = ['No. Empleado', 'Nombre', 'Apellido Paterno', 'Apellido Materno', 'Centro de Trabajo', 'Nombre de Curso',
            'Duración curso (hrs)', 'Progreso global', 'Iniciado', 'Completado', 'Calificación Evaluación'];
        $progress = $this->makeXlsx([
            $headers,
            ['1', 'Uno', 'A', 'B', 'Oficina', 'NRM-HIG-002-EL-26 | Higiene', 1, 1, new DateTime('2026-05-01'), new DateTime('2026-06-01'), 90],
            ['2', 'Dos', 'A', 'B', 'Oficina', 'NRM-HIG-002-EL-26 | Higiene', 1, 0, '', '', ''],
        ], 'Reporte de progreso de capacitaciones.xlsx');
        $personal = $this->makeXlsx([
            ['No. de empleado', 'Nombre', 'Unidad de negocio', 'Departamento', 'Puesto'],
            ['1', 'Uno', 'Corporativo', 'Mera University', 'GERENTE GENERAL'],
            ['2', 'Dos', 'Corporativo', 'Sistemas', 'ANALISTA'],
        ], 'Reporte de personal.xlsx');

        $data = (new ProgressReportBuilder(app(ReportWorkbookReader::class), app(FastSheetReader::class)))->build($progress, $personal);

        $this->assertSame(['Mera University', 1, 1], [$data['people']['1']['department'], $data['people']['1']['level'], $data['people']['1']['leader_rank']]);
        $this->assertSame(['Sistemas', null, null], [$data['people']['2']['department'], $data['people']['2']['level'], $data['people']['2']['leader_rank']]);
    }

    public function test_el_seeder_marca_tema_y_cursos_comunes_sin_crear_cursos(): void
    {
        CatalogCourse::create(['code' => 'NRM-HIG-002-EL-26', 'route' => 'Normativo', 'sub' => 'HIG', 'number' => 2, 'modality' => 'EL',
            'year' => 2026, 'title' => 'Higiene', 'short_title' => 'Higiene']);

        $this->seed(\Database\Seeders\DashboardCourseSettingsSeeder::class);

        $course = CatalogCourse::firstWhere('code', 'NRM-HIG-002-EL-26');
        $this->assertSame([4, true], [$course->topic, $course->all_staff]);
        $this->assertSame(1, CatalogCourse::count());
        $this->assertCount(12, array_filter(\Database\Seeders\DashboardCourseSettingsSeeder::COURSES, fn ($c) => $c[1]));
    }
}

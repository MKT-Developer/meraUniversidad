<?php

namespace App\Services\Dashboard;

use App\Models\CatalogCourse;
use App\Models\DashboardView;
use App\Models\PositionPriority;
use App\Models\ProgressReport;
use Illuminate\Support\Facades\DB;

/**
 * Datos de una vista del dashboard mensual (docs/funcionalidades/dashboard-mensual.md §2, §3 y §6) a partir
 * de un corte del seguimiento anual. El servidor entrega SOLO los datos del filtro de la vista; de otras
 * localidades únicamente el ranking (nombre, colaboradores y porcentaje). El tablero (JS) calcula las
 * pestañas con estos datos.
 *
 * Estados por asignación: c = completo, e = falta evaluación, p = en curso, n = sin iniciar.
 */
class DashboardData
{
    private const CODES = [
        DashboardRules::COMPLETE => 'c',
        DashboardRules::MISSING_EVALUATION => 'e',
        DashboardRules::IN_PROGRESS => 'p',
        DashboardRules::NOT_STARTED => 'n',
    ];

    /** @var array<string, array<string,mixed>>|null número de empleado → persona (incluida) */
    private ?array $people = null;

    /** @var list<array<string,mixed>>|null asignaciones normalizadas */
    private ?array $items = null;

    /** @var array<string, CatalogCourse|null> */
    private array $courses = [];

    public function __construct(
        private readonly ProgressReport $report,
        private readonly DashboardRules $rules = new DashboardRules,
    ) {}

    /**
     * @param  string|null  $locality  filtro de localidad (null = todas; solo vistas internas)
     * @param  string|null  $area  filtro de área o centro dentro de la localidad
     * @param  bool  $internal  vista interna (con sesión): incluye calificación por persona y actividad por mes
     */
    public function payload(?string $locality = null, ?string $area = null, bool $internal = false): array
    {
        $this->load();
        $config = config('mera.dashboard');

        $people = array_filter($this->people, fn ($p) => ($locality === null || $p['locality'] === $locality)
            && ($area === null || $p['area'] === $area));
        $items = array_values(array_filter($this->items, fn ($i) => isset($people[$i['employee_number']])));

        $courseCodes = array_values(array_unique(array_column($items, 'course_code')));
        sort($courseCodes);
        $courseIndex = array_flip($courseCodes);

        $byPerson = [];
        $hoursByPerson = [];
        foreach ($items as $item) {
            if ($item['status'] === DashboardRules::COMPLETE) {
                // Mismas horas que el resumen: las del reporte y, si no trae, las del catálogo.
                $hoursByPerson[$item['employee_number']] = ($hoursByPerson[$item['employee_number']] ?? 0)
                    + (float) ($item['hours'] ?: $this->course($item['course_code'])?->hours ?: 0);
            }
            $byPerson[$item['employee_number']][$courseIndex[$item['course_code']]] = array_filter([
                self::CODES[$item['status']],
                $internal && $item['grade'] !== null ? (float) $item['grade'] : null,
            ], fn ($v) => $v !== null);
        }

        $persons = [];
        foreach ($people as $num => $p) {
            $persons[] = [
                'name' => $p['full_name'],
                'locality' => $p['locality'],
                'area' => $p['area'],
                'department' => $p['department'],
                'position' => $p['position'],
                'level' => $p['level'],
                'rank' => $p['leader_rank'],
                'hours' => round($hoursByPerson[$num] ?? 0, 2),
                'courses' => (object) ($byPerson[$num] ?? []),
            ];
        }

        usort($persons, fn ($a, $b) => [$a['locality'], $a['area'], $a['rank'] ?? PHP_INT_MAX, $a['name']]
            <=> [$b['locality'], $b['area'], $b['rank'] ?? PHP_INT_MAX, $b['name']]);

        return [
            'corte' => $this->report->cut_date->format('Y-m-d'),
            'internal' => $internal,
            'filter' => ['locality' => $locality, 'area' => $area],
            'uma' => ['daily' => $config['uma_daily'], 'min' => $config['uma_min'], 'max' => $config['uma_max']],
            'passing' => ['default' => $config['passing_grade'], 'options' => $config['passing_grade_options']],
            'ranking_colors' => ['yellow_below' => $config['ranking_yellow_below'], 'red_below' => $config['ranking_red_below']],
            'topics' => $config['topics'],
            'levels' => PositionPriority::LEVEL_LABELS,
            'regulatory_topics' => $config['regulatory_topics'],
            'courses' => array_map(fn ($code) => $this->courseInfo($code) + $this->courseStats($items, $code), $courseCodes),
            'persons' => $persons,
            'summary' => $this->summary($items),
            'ranking' => $this->ranking('locality'),
            'ranking_areas' => $locality === $config['corporate_locality'] || $internal
                ? $this->ranking('area', $config['corporate_locality']) : [],
            'localities' => $internal ? array_column($this->ranking('locality'), 'name') : [],
            'activity' => $internal ? $this->activity($locality) : null,
        ];
    }

    /** Payload de una vista configurada. */
    public function forView(DashboardView $view, ?string $previewArea = null): array
    {
        return $this->payload($view->locality, $view->area ?? $previewArea, $view->isInternal());
    }

    /**
     * Ranking por localidad (o por área dentro de una localidad): avance en los cursos comunes
     * (all_staff) = completos ÷ asignados. Solo nombre, colaboradores y porcentaje.
     *
     * @return list<array{name: string, people: int, pct: float}>
     */
    public function ranking(string $by = 'locality', ?string $withinLocality = null): array
    {
        $this->load();
        $groups = [];

        foreach ($this->people as $p) {
            if ($withinLocality !== null && $p['locality'] !== $withinLocality) {
                continue;
            }
            $groups[$p[$by]]['people'][$p['employee_number']] = true;
        }

        foreach ($this->items as $item) {
            $p = $this->people[$item['employee_number']];
            if (($withinLocality !== null && $p['locality'] !== $withinLocality) || ! $this->isCommon($item['course_code'])) {
                continue;
            }
            $g = &$groups[$p[$by]];
            $g['assigned'] = ($g['assigned'] ?? 0) + 1;
            $g['complete'] = ($g['complete'] ?? 0) + ($item['status'] === DashboardRules::COMPLETE ? 1 : 0);
            unset($g);
        }

        $rows = [];
        foreach ($groups as $name => $g) {
            $rows[] = [
                'name' => (string) $name,
                'people' => count($g['people'] ?? []),
                'pct' => ($g['assigned'] ?? 0) > 0 ? round($g['complete'] / $g['assigned'], 4) : 0.0,
            ];
        }

        usort($rows, fn ($a, $b) => [$b['pct'], $a['name']] <=> [$a['pct'], $b['name']]);

        return $rows;
    }

    /** Totales del filtro: avance (comunes), pendientes, falta de evaluación, horas, riesgo STPS. */
    private function summary(array $items): array
    {
        $people = [];
        $common = ['assigned' => 0, 'complete' => 0];
        $hours = 0.0;
        $grades = [];
        $assigned = 0;

        foreach ($items as $item) {
            $num = $item['employee_number'];
            $people[$num] ??= ['pending' => false, 'missing_eval' => false, 'regulatory_pending' => false, 'complete' => 0];
            $assigned++;
            $course = $this->course($item['course_code']);

            if ($item['status'] === DashboardRules::COMPLETE) {
                $people[$num]['complete']++;
                $hours += (float) ($item['hours'] ?: $course?->hours ?: 0);
            } else {
                $people[$num]['pending'] = true;
                $people[$num]['missing_eval'] = $people[$num]['missing_eval'] || $item['status'] === DashboardRules::MISSING_EVALUATION;
                $people[$num]['regulatory_pending'] = $people[$num]['regulatory_pending'] || $this->rules->isRegulatory($course);
            }

            if ($this->isCommon($item['course_code'])) {
                $common['assigned']++;
                $common['complete'] += $item['status'] === DashboardRules::COMPLETE ? 1 : 0;
            }

            if ($item['grade'] !== null && $item['status'] === DashboardRules::COMPLETE) {
                $grades[] = (float) $item['grade'];
            }
        }

        $count = count($people);
        $risk = $this->rules->stpsRisk(count(array_filter($people, fn ($p) => $p['regulatory_pending'])));

        return [
            'people' => $count,
            'progress' => $common['assigned'] ? round($common['complete'] / $common['assigned'], 4) : 0.0,
            'courses_per_person' => $count ? round($assigned / $count, 2) : 0.0,
            'hours_per_person' => $count ? round($hours / $count, 2) : 0.0,
            'man_hours' => round($hours, 2),
            'avg_grade' => $grades ? round(array_sum($grades) / count($grades), 1) : null,
            'people_with_pending' => count(array_filter($people, fn ($p) => $p['pending'])),
            'people_missing_evaluation' => count(array_filter($people, fn ($p) => $p['missing_eval'])),
            'people_all_complete' => count(array_filter($people, fn ($p) => ! $p['pending'])),
            'risk' => $risk,
        ];
    }

    /** Cursos completados por mes (y por localidad sin filtro), por fecha de completado. Solo vistas internas. */
    private function activity(?string $locality): array
    {
        $months = [];

        foreach ($this->items as $item) {
            $p = $this->people[$item['employee_number']];
            if ($item['status'] !== DashboardRules::COMPLETE || ! $item['completed_at'] || ($locality !== null && $p['locality'] !== $locality)) {
                continue;
            }
            $month = substr((string) $item['completed_at'], 0, 7);
            $months[$month][$p['locality']] = ($months[$month][$p['locality']] ?? 0) + 1;
        }

        ksort($months);

        return array_map(fn ($m, $byLocality) => ['month' => $m, 'total' => array_sum($byLocality), 'localities' => $byLocality],
            array_keys($months), $months);
    }

    /** Asignados, completos, falta de evaluación y calificación promedio del curso dentro del filtro. */
    private function courseStats(array $items, string $code): array
    {
        $stats = ['assigned' => 0, 'complete' => 0, 'missing_evaluation' => 0];
        $grades = [];

        foreach ($items as $item) {
            if ($item['course_code'] !== $code) {
                continue;
            }
            $stats['assigned']++;
            $stats['complete'] += $item['status'] === DashboardRules::COMPLETE ? 1 : 0;
            $stats['missing_evaluation'] += $item['status'] === DashboardRules::MISSING_EVALUATION ? 1 : 0;
            if ($item['grade'] !== null && $item['status'] === DashboardRules::COMPLETE) {
                $grades[] = (float) $item['grade'];
            }
        }

        return $stats + ['avg_grade' => $grades ? round(array_sum($grades) / count($grades), 1) : null];
    }

    private function courseInfo(string $code): array
    {
        $course = $this->course($code);

        return [
            'code' => $code,
            'name' => $course?->short_title ?? $code,
            'hours' => (float) ($course?->hours ?? 0),
            'modality' => $course?->modality,
            'topic' => $course?->topic,
            'common' => $this->isCommon($code),
            'optional' => $this->rules->isOptional($code),
            'regulatory' => $this->rules->isRegulatory($course),
        ];
    }

    private function isCommon(string $code): bool
    {
        return (bool) $this->course($code)?->all_staff;
    }

    private function course(string $code): ?CatalogCourse
    {
        if (! array_key_exists($code, $this->courses)) {
            $this->courses[$code] = CatalogCourse::resolve($code);
        }

        return $this->courses[$code];
    }

    /** Personas incluidas (§4) y asignaciones normalizadas del corte, una sola vez por petición. */
    private function load(): void
    {
        if ($this->people !== null) {
            return;
        }

        $this->people = [];
        DB::table('progress_report_people')->where('progress_report_id', $this->report->id)
            ->orderBy('id')->get(['employee_number', 'full_name', 'locality', 'work_center', 'area', 'department', 'position', 'level', 'leader_rank'])
            ->each(function ($row) {
                $p = (array) $row;
                if (! $this->rules->includesPerson($p)) {
                    return;
                }
                $p['area'] = $this->rules->areaOf($p);
                $p['level'] = $p['level'] === null ? null : (int) $p['level'];
                $p['leader_rank'] = $p['leader_rank'] === null ? null : (int) $p['leader_rank'];
                $this->people[$p['employee_number']] = $p;
            });

        $rows = DB::table('progress_report_items as i')
            ->join('progress_report_people as p', 'p.id', '=', 'i.progress_report_person_id')
            ->where('i.progress_report_id', $this->report->id)
            ->get(['p.employee_number', 'i.course_code', 'i.progress', 'i.grade', 'i.hours', 'i.completed_at'])
            ->filter(fn ($r) => isset($this->people[$r->employee_number]))
            ->map(fn ($r) => [
                'employee_number' => $r->employee_number,
                'course_code' => $r->course_code,
                'progress' => (float) $r->progress,
                'grade' => $r->grade === null ? null : (float) $r->grade,
                'hours' => (float) $r->hours,
                'completed_at' => $r->completed_at,
            ]);

        $codes = $rows->pluck('course_code')->unique();
        $courses = $codes->mapWithKeys(fn ($c) => [$c => $this->course($c)])->all();

        $this->items = $this->rules->normalize($rows->all(), $courses);
    }
}

<?php

namespace App\Services\Dashboard;

use App\Models\CatalogCourse;

/**
 * Reglas de datos y de cálculo del dashboard mensual (docs/funcionalidades/dashboard-mensual.md §3 y §4),
 * con los valores de config('mera.dashboard'). Se aplican al LEER un corte del seguimiento anual: el corte
 * guardado no cambia, así el seguimiento anual sigue con sus propias reglas.
 *
 * Trabaja con arreglos simples (persona: locality, position, department; asignación: course_code,
 * progress, grade, completed_at) para poder usarse con consultas a la base o en pruebas.
 */
final class DashboardRules
{
    /** Estado de una asignación en el dashboard. */
    public const COMPLETE = 'completo';

    public const MISSING_EVALUATION = 'falta_evaluacion';  // 100 % sin evaluación: cuenta como pendiente

    public const IN_PROGRESS = 'en_curso';

    public const NOT_STARTED = 'sin_iniciar';

    /** Orden de "más avanzado" para elegir entre asignaciones repetidas del mismo curso. */
    private const ADVANCE = [self::NOT_STARTED => 0, self::IN_PROGRESS => 1, self::MISSING_EVALUATION => 2, self::COMPLETE => 3];

    private array $config;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? config('mera.dashboard');
    }

    /** ¿La persona entra al dashboard? (§4: México y Panamá, sin el Director General de Corporativo). */
    public function includesPerson(array $person): bool
    {
        $locality = (string) ($person['locality'] ?? '');

        if ($locality === '' || in_array($locality, $this->config['excluded_localities'], true)) {
            return false;
        }

        foreach ($this->config['excluded_people'] as [$excludedLocality, $position]) {
            if ($locality === $excludedLocality && mb_strtolower((string) ($person['position'] ?? '')) === mb_strtolower($position)) {
                return false;
            }
        }

        return true;
    }

    /** ¿El curso es del año del dashboard? (código terminado en -26, con o sin sufijo de país). */
    public function includesCourse(string $code): bool
    {
        $parts = explode('-', $code);

        return isset($parts[4]) && 2000 + (int) substr($parts[4], 0, 2) === $this->config['year'];
    }

    /**
     * Área o centro de la persona. En Corporativo, el departamento con sus uniones (Mera University →
     * Recursos Humanos, Star Island → Comedor); en las localidades, el centro de trabajo.
     */
    public function areaOf(array $person): string
    {
        if (($person['locality'] ?? null) === $this->config['corporate_locality']) {
            $department = trim((string) ($person['department'] ?? '')) ?: 'Sin área';

            return $this->config['corporate_area_unions'][$department] ?? $department;
        }

        return trim((string) ($person['work_center'] ?? '')) ?: 'Sin centro';
    }

    /** Estado de una asignación (§3.1): completo = 100 % y evaluación, salvo cursos sin evaluación. */
    public function status(array $item, ?CatalogCourse $course = null): string
    {
        $progress = (float) ($item['progress'] ?? 0);

        if ($progress <= 0) {
            return self::NOT_STARTED;
        }

        if ($progress < 1) {
            return self::IN_PROGRESS;
        }

        $needsEvaluation = ! in_array($item['course_code'], $this->config['no_evaluation_courses'], true)
            && ($course?->has_evaluation ?? true);

        return $needsEvaluation && ($item['grade'] ?? null) === null ? self::MISSING_EVALUATION : self::COMPLETE;
    }

    public function isOptional(string $code): bool
    {
        return in_array($code, $this->config['optional_courses'], true);
    }

    /**
     * Una asignación por persona y curso, la más avanzada (§4). Los cursos opcionales sin completar se
     * quitan: no cuentan como asignados ni como pendientes.
     *
     * @param  iterable<array>  $items  asignaciones con employee_number, course_code, progress, grade
     * @param  array<string, CatalogCourse|null>  $courses  código → curso del catálogo
     * @return list<array> asignaciones con la llave 'status'
     */
    public function normalize(iterable $items, array $courses = []): array
    {
        $best = [];

        foreach ($items as $item) {
            if (! $this->includesCourse($item['course_code'])) {
                continue;
            }

            $item['status'] = $this->status($item, $courses[$item['course_code']] ?? null);
            $key = $item['employee_number'].'|'.$item['course_code'];
            $current = $best[$key] ?? null;

            if ($current === null || $this->isMoreAdvanced($item, $current)) {
                $best[$key] = $item;
            }
        }

        return array_values(array_filter($best, fn ($i) => ! $this->isOptional($i['course_code']) || $i['status'] === self::COMPLETE));
    }

    /** Pendiente = asignado y no completo (incluye "Falta evaluación"). */
    public function isPending(array $item): bool
    {
        return $item['status'] !== self::COMPLETE;
    }

    public function isRegulatory(?CatalogCourse $course): bool
    {
        return $course !== null && in_array($course->topic, $this->config['regulatory_topics'], true);
    }

    /** Riesgo STPS en pesos para N personas con al menos un curso normativo pendiente (§3.3). */
    public function stpsRisk(int $people): array
    {
        $uma = $this->config['uma_daily'];

        return [
            'people' => $people,
            'min' => round($people * $this->config['uma_min'] * $uma, 2),
            'max' => round($people * $this->config['uma_max'] * $uma, 2),
        ];
    }

    private function isMoreAdvanced(array $candidate, array $current): bool
    {
        $a = self::ADVANCE[$candidate['status']];
        $b = self::ADVANCE[$current['status']];

        return $a > $b
            || ($a === $b && (float) $candidate['progress'] > (float) $current['progress'])
            || ($a === $b && (float) $candidate['progress'] === (float) $current['progress'] && (float) ($candidate['grade'] ?? -1) > (float) ($current['grade'] ?? -1));
    }
}

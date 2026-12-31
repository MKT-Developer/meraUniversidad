<?php

namespace Database\Seeders;

use App\Models\CatalogCourse;
use Illuminate\Database\Seeder;

/**
 * Tema y "todo el personal" de los cursos 2026 (docs/funcionalidades/dashboard-mensual.md §5), tomados de la
 * configuración del ejemplo de Capacitación del 2026-11-17 (42 cursos; 12 comunes). Solo ACTUALIZA cursos que
 * ya están en el catálogo (por código o alias); no crea ninguno. Lo ejecuta Jesús, con respaldo previo:
 *   php artisan db:seed --class=DashboardCourseSettingsSeeder
 *
 * ⚠ Por confirmar con Capacitación: en su ejemplo NRM-SEG-011-EL-26 aparece dos veces (tema 2 y común; tema 1
 * y no común). Aquí gana la primera. NRM-SEG-006-BL-26 viene con tema 6 (Competencias) aunque es normativo.
 */
class DashboardCourseSettingsSeeder extends Seeder
{
    /** código => [tema, todo el personal] */
    public const COURSES = [
        'NRM-HIG-002-EL-26' => [4, true], 'NRM-SEG-002-EL-26' => [1, true], 'NRM-SEG-004-EL-26' => [3, true],
        'NRM-SEG-005-EL-26' => [3, true], 'NRM-SEG-008-EL-26' => [1, true], 'NRM-SEG-011-EL-26' => [2, true],
        'CMP-OPE-001-EL-26' => [6, true], 'CMP-OPE-002-EL-26' => [6, true], 'CMP-OPE-003-EL-26' => [6, true],
        'CMP-OPE-004-EL-26' => [6, true], 'NEG-CUL-002-EL-26' => [5, true], 'NEG-CUL-003-EL-26' => [5, true],
        'NRM-HIG-003-EL-26' => [4, false], 'NEG-OPE-006-EL-26' => [5, false], 'NRM-HIG-003-BL-26' => [4, false],
        'NRM-HIG-005-BL-26' => [4, false], 'NRM-SEG-001-BL-26' => [1, false], 'NRM-SEG-004-BL-26' => [2, false],
        'NRM-SEG-005-BL-26' => [2, false], 'NRM-SEG-006-BL-26' => [6, false], 'NRM-SEG-006-EL-26' => [1, false],
        'NRM-SEG-007-EL-26' => [1, false], 'NRM-SEG-010-EL-26' => [2, false],
        'CMP-LID-002-BL-26' => [6, false], 'CMP-LID-003-BL-26' => [6, false], 'CMP-LID-004-BL-26' => [6, false],
        'CMP-LID-005-BL-26' => [6, false], 'CMP-LID-006-BL-26' => [6, false], 'CMP-LID-009-BL-26' => [6, false],
        'CMP-SUP-001-EL-26' => [6, false], 'CMP-SUP-002-EL-26' => [6, false], 'CMP-SUP-003-EL-26' => [6, false],
        'CMP-SUP-004-EL-26' => [6, false], 'NEG-CUL-001-BL-26' => [5, false], 'NEG-CUL-004-EL-26' => [5, false],
        'NEG-OPE-002-EL-26' => [5, false], 'NEG-OPE-003-EL-26' => [5, false], 'NEG-OPE-004-EL-26' => [5, false],
        'NEG-OPE-005-EL-26' => [5, false], 'NEG-OPE-009-BL-26' => [5, false], 'NEG-OPE-010-BL-26' => [5, false],
    ];

    public function run(): void
    {
        $missing = [];

        foreach (self::COURSES as $code => [$topic, $allStaff]) {
            $course = CatalogCourse::resolve($code);

            if ($course === null) {
                $missing[] = $code;

                continue;
            }

            $course->forceFill(['topic' => $topic, 'all_staff' => $allStaff])->save();
        }

        $this->command?->info((count(self::COURSES) - count($missing)).' cursos actualizados.');

        if ($missing) {
            $this->command?->warn('No están en el catálogo (agrégalos y vuelve a ejecutar): '.implode(', ', $missing));
        }
    }
}

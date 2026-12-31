<?php

namespace Database\Seeders;

use App\Models\DashboardView;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Vistas del dashboard mensual (docs/funcionalidades/dashboard-mensual.md §2) desde la configuración de
 * Capacitación (database/seeders/data/dashboard-vistas.json). Crea o actualiza por slug; nunca toca los
 * enlaces (token) ni la bitácora. Agregar una localidad o un área = una entrada en el JSON y volver a
 * ejecutar (lo ejecuta Jesús): php artisan db:seed --class=DashboardViewsSeeder
 */
class DashboardViewsSeeder extends Seeder
{
    public function run(): void
    {
        $config = json_decode(file_get_contents(database_path('seeders/data/dashboard-vistas.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($config['vistas'] as $sort => $view) {
            DashboardView::updateOrCreate(['slug' => self::slug($view)], [
                'type' => $view['tipo'],
                'title' => $view['titulo'],
                'locality' => $view['filtro']['localidad'] ?? null,
                'area' => $view['filtro']['area'] ?? null,
                'tabs' => $view['pestanas'],
                'selectors' => $view['selectores'],
                'recipient' => $view['destinatario'],
                'sort' => $sort,
            ]);
        }

        $this->command?->info(count($config['vistas']).' vistas listas.');
    }

    /** maestro, corporativo-interna, veracruz, corporativo-recursos-humanos… */
    public static function slug(array $view): string
    {
        if ($view['tipo'] === DashboardView::TYPE_INTERNAL) {
            return isset($view['filtro']['localidad']) ? Str::slug($view['filtro']['localidad']).'-interna' : 'maestro';
        }

        return Str::slug(implode(' ', array_filter([$view['filtro']['localidad'] ?? null, $view['filtro']['area'] ?? null])));
    }
}

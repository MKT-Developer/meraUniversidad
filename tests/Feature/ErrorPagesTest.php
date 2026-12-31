<?php

namespace Tests\Feature;

use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Páginas de error con la marca MERA (resources/views/errors, layouts/error). Sin RefreshDatabase
 * a propósito: ninguna debe consultar la base de datos.
 */
class ErrorPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);

        Route::get('/_error/{status}', fn (int $status) => abort($status, 'Detalle interno'));
        Route::post('/_formulario', fn () => throw new TokenMismatchException);
        Route::get('/_falla', fn () => throw new RuntimeException('SQLSTATE detalle interno'));
        Route::get('/_limite', fn () => abort(429, '', ['Retry-After' => 45]));
    }

    public static function statuses(): array
    {
        return [
            [401, 'Necesitas iniciar sesión'],
            [402, 'Esta página no está disponible'],
            [403, 'No tienes acceso a esta página'],
            [404, 'No encontramos esta página'],
            [405, 'Esta dirección no se puede abrir así'],
            [413, 'El archivo es demasiado grande'],
            [419, 'La página caducó'],
            [429, 'Demasiados intentos seguidos'],
            [500, 'Algo falló de nuestro lado'],
            [503, 'Estamos en mantenimiento'],
            // Sin página propia: usan 4xx y 5xx.
            [418, 'No pudimos abrir esta página'],
            [504, 'El sitio no pudo responder'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_each_error_has_its_mera_page(int $status, string $title): void
    {
        DB::enableQueryLog();

        $this->get('/_error/'.$status)
            ->assertStatus($status)
            ->assertSee($title)
            ->assertSee('Error '.$status)
            ->assertSee('images/logo_university.svg')
            ->assertSee('Entorno de pruebas')
            ->assertDontSee('Detalle interno')
            // Sin build: debe verse aunque falte public/build.
            ->assertDontSee('/build/');

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_unexpected_errors_do_not_reveal_details(): void
    {
        $this->get('/_falla')->assertStatus(500)
            ->assertSee('Algo falló de nuestro lado')->assertSee('Hora del error')
            ->assertDontSee('SQLSTATE')->assertDontSee('RuntimeException');
    }

    public function test_expired_form_returns_to_its_page_only_within_the_site(): void
    {
        $this->post('/_formulario', [], ['referer' => url('/iniciar-sesion')])->assertStatus(419)
            ->assertSee('href="'.url('/iniciar-sesion').'"', false);

        $this->post('/_formulario', [], ['referer' => 'https://otro-sitio.example/x'])->assertStatus(419)
            ->assertDontSee('otro-sitio.example');
    }

    public function test_rate_limit_says_how_long_to_wait(): void
    {
        $this->get('/_limite')->assertStatus(429)->assertHeader('Retry-After', 45)->assertSee('en 45 segundos.');
        $this->get('/_error/429')->assertSee('en un minuto.');
    }

    public function test_maintenance_page_can_be_prerendered(): void
    {
        // `php artisan down --render="errors::503"` la dibuja sin excepción.
        $this->view('errors.503')->assertSee('Estamos en mantenimiento')->assertSee('en unos minutos.');
    }

    public function test_production_has_no_test_banner_and_json_stays_json(): void
    {
        $this->getJson('/_error/404')->assertNotFound()->assertHeader('Content-Type', 'application/json');

        $this->app['env'] = 'production';
        $this->get('/_error/404')->assertNotFound()->assertDontSee('Entorno de pruebas');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vistas del dashboard mensual (docs/funcionalidades/dashboard-mensual.md §2 y §6): el mismo tablero con un
 * filtro. Agregar una localidad o un área = una fila. El token es el enlace de las vistas que se envían;
 * las internas no tienen token (solo con sesión). Solo aditiva.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dashboard_views', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('type', 20);                      // interna, localidad, area
            $table->string('title', 150);
            $table->string('locality', 80)->nullable();      // filtro; null = todas
            $table->string('area', 80)->nullable();          // filtro de área de Corporativo
            $table->json('tabs');
            $table->json('selectors')->nullable();
            $table->string('recipient', 150)->nullable();    // descripción ("Gerencia de Veracruz"), no correos
            $table->string('token', 64)->nullable()->unique();
            $table->timestamp('token_renewed_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedInteger('visits')->default(0);
            $table->timestamp('last_visited_at')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['type', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_views');
    }
};

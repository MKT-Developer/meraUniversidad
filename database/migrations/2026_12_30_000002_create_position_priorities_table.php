<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orden de líder por puesto (docs/funcionalidades/dashboard-mensual.md §3.6): no viene en los reportes de la
 * plataforma; Capacitación lo define por puesto en un archivo de configuración. Solo aditiva.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('position_priorities', function (Blueprint $table) {
            $table->id();
            $table->string('position', 150)->unique();   // puesto normalizado (OrgMapper::titleCase)
            $table->unsignedTinyInteger('level');         // PositionPriority::LEVEL_*
            $table->unsignedSmallInteger('rank');         // menor = más arriba en la estructura
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('position_priorities');
    }
};

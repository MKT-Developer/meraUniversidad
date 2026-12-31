<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard mensual (docs/funcionalidades/dashboard-mensual.md §5 y §8): departamento, nivel en la
 * estructura y prioridad de líder por persona. Solo aditiva: los cortes anteriores quedan con null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('progress_report_people', function (Blueprint $table) {
            $table->string('department', 150)->nullable()->after('area');
            $table->unsignedTinyInteger('level')->nullable()->after('position');      // 1 gerencia y dirección … 4 equipo operativo
            $table->unsignedSmallInteger('leader_rank')->nullable()->after('level');  // menor = más arriba
        });
    }

    public function down(): void
    {
        Schema::table('progress_report_people', function (Blueprint $table) {
            $table->dropColumn(['department', 'level', 'leader_rank']);
        });
    }
};

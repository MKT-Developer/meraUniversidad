<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dashboard mensual (docs/funcionalidades/dashboard-mensual.md §5): tema de capacitación (1–6) y si el curso
 * es de todo el personal (los cursos comunes que cuentan para el % del ranking). Normativo = tema 1 a 4.
 * Solo aditiva.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_catalog', function (Blueprint $table) {
            $table->unsignedTinyInteger('topic')->nullable()->after('route');
            $table->boolean('all_staff')->default(false)->after('topic');
        });
    }

    public function down(): void
    {
        Schema::table('course_catalog', function (Blueprint $table) {
            $table->dropColumn(['topic', 'all_staff']);
        });
    }
};

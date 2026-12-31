<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Orden de líder por puesto (docs/funcionalidades/dashboard-mensual.md §3.6). Sin datos personales. */
class PositionPriority extends Model
{
    public const LEVEL_MANAGEMENT = 1;   // gerencia y dirección

    public const LEVEL_MIDDLE = 2;       // mandos medios

    public const LEVEL_SUPERVISION = 3;  // supervisión

    public const LEVEL_OPERATIVE = 4;    // equipo operativo

    public const LEVEL_LABELS = [
        self::LEVEL_MANAGEMENT => 'Gerencia y dirección',
        self::LEVEL_MIDDLE => 'Mandos medios',
        self::LEVEL_SUPERVISION => 'Supervisión',
        self::LEVEL_OPERATIVE => 'Equipo operativo',
    ];

    protected $fillable = ['position', 'level', 'rank'];

    protected $casts = [
        'level' => 'integer',
        'rank' => 'integer',
    ];
}

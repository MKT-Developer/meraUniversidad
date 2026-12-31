<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Vista del dashboard mensual (docs/funcionalidades/dashboard-mensual.md §2 y §6). Las internas solo se
 * ven con sesión; las de localidad y área se abren con su enlace (token) mientras no esté revocado.
 */
class DashboardView extends Model
{
    public const TYPE_INTERNAL = 'interna';

    public const TYPE_LOCALITY = 'localidad';

    public const TYPE_AREA = 'area';

    public const TYPES = [self::TYPE_INTERNAL, self::TYPE_LOCALITY, self::TYPE_AREA];

    protected $fillable = [
        'slug', 'type', 'title', 'locality', 'area', 'tabs', 'selectors', 'recipient', 'sort',
    ];

    // El token no se asigna en masa: solo con renewToken().
    protected $hidden = ['token'];

    protected $casts = [
        'tabs' => 'array',
        'selectors' => 'array',
        'visits' => 'integer',
        'sort' => 'integer',
        'token_renewed_at' => 'datetime',
        'revoked_at' => 'datetime',
        'last_visited_at' => 'datetime',
    ];

    public function isInternal(): bool
    {
        return $this->type === self::TYPE_INTERNAL;
    }

    /** Enlace activo: vista que se envía, con token y sin revocar. */
    public function hasActiveLink(): bool
    {
        return ! $this->isInternal() && $this->token !== null && $this->revoked_at === null;
    }

    /** Crea o renueva el enlace: el token anterior deja de funcionar. */
    public function renewToken(): string
    {
        if ($this->isInternal()) {
            throw new \LogicException('Las vistas internas no tienen enlace: solo se ven con sesión.');
        }

        $this->forceFill([
            'token' => Str::random(64),
            'token_renewed_at' => now(),
            'revoked_at' => null,
        ])->save();

        return $this->token;
    }

    public function revoke(): void
    {
        $this->forceFill(['revoked_at' => now()])->save();
    }

    /** Vista por token; null si no existe, es interna o está revocada (el controlador responde 404). */
    public static function findByActiveToken(string $token): ?self
    {
        if (strlen($token) !== 64) {
            return null;
        }

        $view = static::query()
            ->where('token', $token)
            ->whereNull('revoked_at')
            ->where('type', '!=', self::TYPE_INTERNAL)
            ->first();

        // MySQL compara sin distinguir mayúsculas (collation *_ci): el token debe coincidir exacto.
        return $view && hash_equals((string) $view->token, $token) ? $view : null;
    }

    public function sharedUrl(): ?string
    {
        return $this->hasActiveLink() ? route('monthly-dashboard.shared', $this->token) : null;
    }

    public function recordVisit(): void
    {
        $this->newQuery()->whereKey($this->getKey())->update([
            'visits' => $this->visits + 1,
            'last_visited_at' => now(),
        ]);
        $this->visits++;
    }
}

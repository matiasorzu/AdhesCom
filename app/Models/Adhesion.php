<?php

namespace App\Models;

use App\Enums\EstadoUnidad;
use App\Models\Concerns\PerteneceAOrganizacion;
use App\Models\Concerns\RegistraAuditoria;
use Database\Factories\AdhesionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Adhesion extends Model
{
    /** @use HasFactory<AdhesionFactory> */
    use HasFactory, PerteneceAOrganizacion, RegistraAuditoria, SoftDeletes;

    // Laravel pluralizaría en inglés como "adhesions".
    protected $table = 'adhesiones';

    protected $fillable = [
        'organizacion_id',
        'motivo',
        'categoria',
        'fecha_inicio',
        'fecha_fin',
        'precio_unitario',
        'cantidad_unidades',
    ];

    protected static function booted(): void
    {
        // Identificador de las URLs públicas: no expone ids correlativos.
        static::creating(function (Adhesion $adhesion) {
            if (! $adhesion->codigo_publico) {
                $adhesion->codigo_publico = static::generarCodigoPublico();
            }
        });
    }

    public static function generarCodigoPublico(): string
    {
        // Sin scopes: el código es único en toda la plataforma, incluidas las eliminadas.
        do {
            $codigo = Str::lower(Str::random(10));
        } while (static::withoutGlobalScopes()->where('codigo_publico', $codigo)->exists());

        return $codigo;
    }

    /**
     * Adhesiones visibles en las rutas públicas, sin depender de quién tenga sesión.
     * RN-01: si la organización no está aprobada (pendiente, rechazada o suspendida), no aparecen.
     */
    public static function publicas(): Builder
    {
        return static::withoutGlobalScope('organizacion')
            ->whereHas('organizacion', fn (Builder $consulta) => $consulta->where('estado', 'aprobada'));
    }

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'precio_unitario' => 'integer',
            'cantidad_unidades' => 'integer',
        ];
    }

    public function organizacion(): BelongsTo
    {
        return $this->belongsTo(Organizacion::class);
    }

    public function unidades(): HasMany
    {
        return $this->hasMany(Unidad::class);
    }

    public function compras(): HasMany
    {
        return $this->hasMany(Compra::class);
    }

    /**
     * Solo se reserva y compra entre fecha_inicio y fecha_fin.
     */
    public function estaVigente(): bool
    {
        return now()->between($this->fecha_inicio, $this->fecha_fin);
    }

    /**
     * Finalizada: ya pasó fecha_fin. Complementa estaVigente(), que incluye el extremo (RF-12).
     */
    public function estaFinalizada(): bool
    {
        return now()->gt($this->fecha_fin);
    }

    /**
     * Solo se edita o elimina si todas sus unidades están disponibles (RN-09, RF-03).
     */
    public function puedeModificarse(): bool
    {
        return ! $this->unidades()->where('estado', '!=', EstadoUnidad::Disponible->value)->exists();
    }
}

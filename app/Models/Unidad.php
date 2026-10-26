<?php

namespace App\Models;

use App\Enums\EstadoUnidad;
use App\Models\Concerns\PerteneceAOrganizacion;
use App\Models\Concerns\RegistraAuditoria;
use Database\Factories\UnidadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unidad extends Model
{
    /** @use HasFactory<UnidadFactory> */
    use HasFactory, PerteneceAOrganizacion, RegistraAuditoria, SoftDeletes;

    // Laravel pluralizaría en inglés como "unidads".
    protected $table = 'unidades';

    protected $fillable = [
        'organizacion_id',
        'adhesion_id',
        'numero',
        'estado',
    ];

    // Igual al default de la columna, para que el modelo recién creado ya lo tenga.
    protected $attributes = [
        'estado' => 'disponible',
    ];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'estado' => EstadoUnidad::class,
            'reservada_hasta' => 'datetime',
        ];
    }

    public function adhesion(): BelongsTo
    {
        return $this->belongsTo(Adhesion::class);
    }

    /**
     * Disponible, o reservada con el bloqueo ya vencido (RN-11).
     */
    public function estaLibre(): bool
    {
        return $this->estado === EstadoUnidad::Disponible
            || ($this->estado === EstadoUnidad::Reservada && $this->reservada_hasta?->isPast());
    }

    /**
     * Una reserva vencida cuenta como disponible aunque el comando de liberación no haya corrido.
     */
    public function estadoEfectivo(): EstadoUnidad
    {
        return $this->estaLibre() ? EstadoUnidad::Disponible : $this->estado;
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class);
    }
}

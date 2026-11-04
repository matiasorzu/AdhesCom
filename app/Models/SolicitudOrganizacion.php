<?php

namespace App\Models;

use App\Enums\EstadoSolicitud;
use Database\Factories\SolicitudOrganizacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Solicitud de alta de una organización, de plataforma: la crea una persona sin cuenta,
 * así que no usa PerteneceAOrganizacion ni RegistraAuditoria.
 */
class SolicitudOrganizacion extends Model
{
    /** @use HasFactory<SolicitudOrganizacionFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'solicitudes_organizacion';

    protected $fillable = [
        'organizacion_nombre',
        'solicitante_nombre',
        'solicitante_correo',
        'solicitante_telefono',
        'nota',
    ];

    // Igual al default de la columna, para que el modelo recién creado ya lo tenga.
    protected $attributes = [
        'estado' => 'pendiente',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoSolicitud::class,
            'revisada_en' => 'datetime',
        ];
    }

    public function revisadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisada_por');
    }

    public function organizacionCreada(): BelongsTo
    {
        return $this->belongsTo(Organizacion::class, 'organizacion_creada_id');
    }
}

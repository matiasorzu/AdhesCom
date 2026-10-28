<?php

namespace App\Models;

use App\Enums\AccionBitacora;
use App\Models\Concerns\PerteneceAOrganizacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Registro de la bitácora: de solo agregado, no se edita ni se borra.
 * No usa RegistraAuditoria; organizacion_id se pasa siempre explícita.
 */
class RegistroOperacion extends Model
{
    use PerteneceAOrganizacion;

    protected $table = 'registro_operaciones';

    const UPDATED_AT = null;

    protected $fillable = [
        'organizacion_id',
        'user_id',
        'adhesion_id',
        'accion',
        'entidad_tipo',
        'entidad_id',
        'descripcion',
        'datos',
    ];

    protected function casts(): array
    {
        return [
            'accion' => AccionBitacora::class,
            'datos' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('La bitácora es de solo agregado: no se puede modificar un registro.'));
        static::deleting(fn () => throw new LogicException('La bitácora es de solo agregado: no se puede eliminar un registro.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adhesion(): BelongsTo
    {
        return $this->belongsTo(Adhesion::class);
    }
}

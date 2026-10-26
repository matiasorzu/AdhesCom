<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAOrganizacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Compra de un adherente sin cuenta: no usa RegistraAuditoria.
 * Como las rutas públicas no tienen usuario, organizacion_id debe asignarse explícitamente.
 */
class Compra extends Model
{
    use PerteneceAOrganizacion, SoftDeletes;

    protected $table = 'compras';

    protected $fillable = [
        'organizacion_id',
        'adhesion_id',
        'nombre',
        'telefono',
        'correo',
        'comprobante',
        'codigo_qr',
        'confirmada_en',
    ];

    protected function casts(): array
    {
        return [
            'confirmada_en' => 'datetime',
            'retirada_en' => 'datetime',
        ];
    }

    public function estaRetirada(): bool
    {
        return $this->retirada_en !== null;
    }

    public function adhesion(): BelongsTo
    {
        return $this->belongsTo(Adhesion::class);
    }

    public function retiradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'retirada_por');
    }

    public function unidades(): HasMany
    {
        return $this->hasMany(Unidad::class);
    }
}

<?php

namespace App\Models;

use App\Enums\EstadoUnidad;
use App\Models\Concerns\PerteneceAOrganizacion;
use App\Models\Concerns\RegistraAuditoria;
use Database\Factories\AdhesionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'precio_unitario' => 'integer',
            'cantidad_unidades' => 'integer',
        ];
    }

    public function unidades(): HasMany
    {
        return $this->hasMany(Unidad::class);
    }

    /**
     * Solo se edita o elimina si todas sus unidades están disponibles (RN-09, RF-03).
     */
    public function puedeModificarse(): bool
    {
        return ! $this->unidades()->where('estado', '!=', EstadoUnidad::Disponible->value)->exists();
    }
}

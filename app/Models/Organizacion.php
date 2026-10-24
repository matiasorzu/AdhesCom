<?php

namespace App\Models;

use Database\Factories\OrganizacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organizacion extends Model
{
    /** @use HasFactory<OrganizacionFactory> */
    use HasFactory, SoftDeletes;

    // Laravel pluralizaría en inglés como "organizacions".
    protected $table = 'organizaciones';

    protected $fillable = [
        'nombre',
        'estado',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}

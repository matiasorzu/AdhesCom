<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Completa created_by y updated_by con el usuario autenticado.
 *
 * En rutas públicas (sin usuario autenticado) los campos no se tocan.
 */
trait RegistraAuditoria
{
    public static function bootRegistraAuditoria(): void
    {
        static::creating(function (Model $modelo) {
            if ($id = Auth::id()) {
                $modelo->created_by = $id;
                $modelo->updated_by = $id;
            }
        });

        static::updating(function (Model $modelo) {
            if ($id = Auth::id()) {
                $modelo->updated_by = $id;
            }
        });
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function actualizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

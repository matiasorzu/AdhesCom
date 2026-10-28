<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Models\RegistroOperacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Registra operaciones en la bitácora. Lo llaman los servicios de dominio,
 * dentro de su propia transacción: si la operación falla, no queda registro.
 */
class BitacoraService
{
    /** Claves que nunca se guardan en datos, a cualquier profundidad. */
    private const CLAVES_PROHIBIDAS = ['nombre', 'telefono', 'correo', 'email', 'password', 'comprobante', 'contraseña'];

    public function registrar(
        AccionBitacora $accion,
        string $descripcion,
        ?Model $entidad = null,
        ?int $organizacionId = null,
        ?int $adhesionId = null,
        array $datos = [],
    ): RegistroOperacion {
        $registro = new RegistroOperacion([
            'organizacion_id' => $organizacionId,
            'user_id' => Auth::id(),
            'adhesion_id' => $adhesionId,
            'accion' => $accion,
            'entidad_tipo' => $entidad ? class_basename($entidad) : '',
            'entidad_id' => $entidad?->getKey(),
            'descripcion' => $descripcion,
            'datos' => $this->sanear($datos) ?: null,
        ]);

        // saveQuietly: PerteneceAOrganizacion completaría un organizacion_id nulo
        // con el del usuario autenticado, y aquí el nulo es intencional.
        $registro->saveQuietly();

        return $registro;
    }

    private function sanear(array $datos): array
    {
        $limpios = [];

        foreach ($datos as $clave => $valor) {
            if (is_string($clave) && in_array(mb_strtolower($clave), self::CLAVES_PROHIBIDAS, true)) {
                continue;
            }

            $limpios[$clave] = is_array($valor) ? $this->sanear($valor) : $valor;
        }

        return $limpios;
    }
}

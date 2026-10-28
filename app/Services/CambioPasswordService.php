<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CambioPasswordService
{
    public function __construct(private BitacoraService $bitacora) {}

    /**
     * Reemplaza la contraseña provisoria. La bitácora no guarda ningún dato de la contraseña.
     */
    public function cambiar(User $usuario, string $password): void
    {
        DB::transaction(function () use ($usuario, $password) {
            $usuario->password = Hash::make($password);
            $usuario->debe_cambiar_password = false;
            $usuario->save();

            // organizacion_id nulo para el administrador de plataforma: queda en la bitácora de plataforma.
            $this->bitacora->registrar(
                AccionBitacora::PasswordCambiada, "Usuario #{$usuario->id} cambió su contraseña",
                $usuario, $usuario->organizacion_id,
            );
        });
    }
}

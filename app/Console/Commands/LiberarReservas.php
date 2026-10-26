<?php

namespace App\Console\Commands;

use App\Enums\EstadoUnidad;
use App\Models\Unidad;
use Illuminate\Console\Command;

/**
 * Devuelve a 'disponible' las unidades con la reserva vencida (RN-11),
 * de todas las organizaciones.
 */
class LiberarReservas extends Command
{
    protected $signature = 'adhesiones:liberar-reservas';

    protected $description = 'Libera las unidades reservadas cuyo bloqueo ya venció';

    public function handle(): int
    {
        // Sin usuario en consola el scope no filtra, pero se quita igual para no depender de eso.
        $liberadas = Unidad::withoutGlobalScope('organizacion')
            ->where('estado', EstadoUnidad::Reservada->value)
            ->where('reservada_hasta', '<', now())
            ->update([
                'estado' => EstadoUnidad::Disponible->value,
                'reserva_token' => null,
                'reservada_hasta' => null,
            ]);

        $this->info("Unidades liberadas: {$liberadas}");

        return self::SUCCESS;
    }
}

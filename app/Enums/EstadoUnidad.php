<?php

namespace App\Enums;

enum EstadoUnidad: string
{
    case Disponible = 'disponible';
    case Reservada = 'reservada';
    case Vendida = 'vendida';
    case Retirada = 'retirada';
    case Extraordinaria = 'extraordinaria';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Reservada => 'Reservada',
            self::Vendida => 'Vendida',
            self::Retirada => 'Retirada',
            self::Extraordinaria => 'Extraordinaria',
        };
    }
}

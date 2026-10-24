<?php

namespace App\Enums;

enum Rol: string
{
    case AdministradorPlataforma = 'administrador_plataforma';
    case AdministradorOrganizacion = 'administrador_organizacion';
    case Tesorero = 'tesorero';
    case EncargadoRetiro = 'encargado_retiro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::AdministradorPlataforma => 'Administrador de plataforma',
            self::AdministradorOrganizacion => 'Administrador de organización',
            self::Tesorero => 'Tesorero',
            self::EncargadoRetiro => 'Encargado de retiro',
        };
    }
}

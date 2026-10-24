<?php

namespace Tests\Unit;

use App\Enums\Rol;
use PHPUnit\Framework\TestCase;

class RolTest extends TestCase
{
    public function test_cada_rol_tiene_su_valor(): void
    {
        $this->assertSame('administrador_plataforma', Rol::AdministradorPlataforma->value);
        $this->assertSame('administrador_organizacion', Rol::AdministradorOrganizacion->value);
        $this->assertSame('tesorero', Rol::Tesorero->value);
        $this->assertSame('encargado_retiro', Rol::EncargadoRetiro->value);
    }

    public function test_cada_rol_tiene_su_etiqueta(): void
    {
        $this->assertSame('Administrador de plataforma', Rol::AdministradorPlataforma->etiqueta());
        $this->assertSame('Administrador de organización', Rol::AdministradorOrganizacion->etiqueta());
        $this->assertSame('Tesorero', Rol::Tesorero->etiqueta());
        $this->assertSame('Encargado de retiro', Rol::EncargadoRetiro->etiqueta());
    }
}

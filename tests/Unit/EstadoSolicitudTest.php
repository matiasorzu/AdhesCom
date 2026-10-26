<?php

namespace Tests\Unit;

use App\Enums\EstadoSolicitud;
use PHPUnit\Framework\TestCase;

class EstadoSolicitudTest extends TestCase
{
    public function test_cada_estado_tiene_su_valor(): void
    {
        $this->assertSame(
            ['pendiente', 'aprobada', 'rechazada'],
            array_column(EstadoSolicitud::cases(), 'value')
        );
    }

    public function test_cada_estado_tiene_su_etiqueta(): void
    {
        $this->assertSame('Pendiente', EstadoSolicitud::Pendiente->etiqueta());
        $this->assertSame('Aprobada', EstadoSolicitud::Aprobada->etiqueta());
        $this->assertSame('Rechazada', EstadoSolicitud::Rechazada->etiqueta());
    }
}

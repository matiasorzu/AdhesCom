<?php

namespace Tests\Unit;

use App\Enums\EstadoUnidad;
use PHPUnit\Framework\TestCase;

class EstadoUnidadTest extends TestCase
{
    public function test_cada_estado_tiene_su_valor(): void
    {
        $this->assertSame(
            ['disponible', 'reservada', 'vendida', 'retirada', 'extraordinaria'],
            array_column(EstadoUnidad::cases(), 'value')
        );
    }

    public function test_cada_estado_tiene_su_etiqueta(): void
    {
        $this->assertSame('Disponible', EstadoUnidad::Disponible->etiqueta());
        $this->assertSame('Reservada', EstadoUnidad::Reservada->etiqueta());
        $this->assertSame('Vendida', EstadoUnidad::Vendida->etiqueta());
        $this->assertSame('Retirada', EstadoUnidad::Retirada->etiqueta());
        $this->assertSame('Extraordinaria', EstadoUnidad::Extraordinaria->etiqueta());
    }
}

<?php

namespace Tests\Unit;

use App\Services\QrService;
use PHPUnit\Framework\TestCase;

class QrServiceTest extends TestCase
{
    public function test_devuelve_un_svg_que_depende_solo_del_codigo(): void
    {
        $servicio = new QrService;
        $codigo = str_repeat('a', 40);

        $svg = $servicio->svg($codigo);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('width="300"', $svg);
        $this->assertSame($svg, $servicio->svg($codigo));
        $this->assertNotSame($svg, $servicio->svg(str_repeat('b', 40)));
    }
}

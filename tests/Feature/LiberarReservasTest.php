<?php

namespace Tests\Feature;

use App\Enums\EstadoUnidad;
use App\Models\Adhesion;
use App\Models\Unidad;
use App\Services\ReservaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiberarReservasTest extends TestCase
{
    use RefreshDatabase;

    public function test_libera_solo_las_reservas_vencidas_de_todas_las_organizaciones(): void
    {
        // Factories distintas: cada adhesión es de otra organización.
        $primera = $this->adhesionConUnidades(3);
        $segunda = $this->adhesionConUnidades(3);
        app(ReservaService::class)->reservar($primera, [1, 2]);
        app(ReservaService::class)->reservar($segunda, [1]);

        $this->travel(11)->minutes();
        $vigente = app(ReservaService::class)->reservar($segunda, [3]);
        Unidad::withoutGlobalScopes()->where('adhesion_id', $primera->id)->where('numero', 3)
            ->update(['estado' => EstadoUnidad::Vendida->value]);

        $this->artisan('adhesiones:liberar-reservas')
            ->expectsOutput('Unidades liberadas: 3')
            ->assertSuccessful();

        $this->assertSame(0, Unidad::withoutGlobalScopes()->whereNotNull('reservada_hasta')->where('reserva_token', '!=', $vigente)->count());
        $this->assertSame(EstadoUnidad::Reservada, $this->unidad($segunda, 3)->estado);
        $this->assertSame(EstadoUnidad::Vendida, $this->unidad($primera, 3)->estado);
        $this->assertSame(EstadoUnidad::Disponible, $this->unidad($primera, 1)->estado);
        $this->assertNull($this->unidad($primera, 1)->reserva_token);
    }

    public function test_esta_programado_cada_minuto(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('adhesiones:liberar-reservas')
            ->assertSuccessful();
    }

    private function adhesionConUnidades(int $cantidad): Adhesion
    {
        $adhesion = Adhesion::factory()->vigente()->create(['cantidad_unidades' => $cantidad]);
        foreach (range(1, $cantidad) as $numero) {
            Unidad::factory()->create(['adhesion_id' => $adhesion->id, 'numero' => $numero]);
        }

        return $adhesion;
    }

    private function unidad(Adhesion $adhesion, int $numero): Unidad
    {
        return Unidad::withoutGlobalScopes()->where('adhesion_id', $adhesion->id)->where('numero', $numero)->first();
    }
}

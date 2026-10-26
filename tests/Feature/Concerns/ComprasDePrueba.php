<?php

namespace Tests\Feature\Concerns;

use App\Models\Adhesion;
use App\Models\Compra;
use App\Services\AdhesionService;
use App\Services\CompraService;
use App\Services\RetiroService;
use Illuminate\Http\UploadedFile;

/**
 * Compras armadas con los flujos reales: compra pública, retiro y anulación.
 * Requiere Storage::fake('local') en el setUp.
 */
trait ComprasDePrueba
{
    private function adhesion(int $organizacionId, array $atributos = []): Adhesion
    {
        return app(AdhesionService::class)->crear(Adhesion::factory()->vigente()->raw([
            'organizacion_id' => $organizacionId,
            'cantidad_unidades' => 10,
            'precio_unitario' => 5000,
            ...$atributos,
        ]));
    }

    /**
     * Compra por el flujo público, sin sesión iniciada.
     *
     * @param  array<int>  $numeros
     * @param  array{nombre?: string, telefono?: string, correo?: string}  $comprador
     */
    private function comprar(Adhesion $adhesion, array $numeros, array $comprador = []): Compra
    {
        auth()->logout();

        $this->post(route('publico.reservar', $adhesion->codigo_publico), ['numeros' => $numeros])->assertSessionHasNoErrors();
        $this->post(route('publico.confirmar', $adhesion->codigo_publico), [
            'nombre' => 'Ana Pérez',
            'telefono' => '0981000000',
            'correo' => 'ana@example.com',
            ...$comprador,
            'comprobante' => UploadedFile::fake()->create('comprobante.jpg', 100, 'image/jpeg'),
        ])->assertSessionHasNoErrors();

        return Compra::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    private function retirar(Compra $compra): void
    {
        app(RetiroService::class)->confirmar($compra->codigo_qr);
    }

    private function anular(Compra $compra): void
    {
        app(CompraService::class)->anular($compra, 'Comprobante falso');
    }
}

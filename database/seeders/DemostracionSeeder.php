<?php

namespace Database\Seeders;

use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\User;
use App\Services\AdhesionService;
use App\Services\CompraService;
use App\Services\ReservaService;
use App\Services\RetiroService;
use App\Services\UnidadExtraordinariaService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Datos de demostración para la defensa y las capturas. No lo llama DatabaseSeeder:
 * se ejecuta con php artisan db:seed --class=DemostracionSeeder.
 *
 * Todo pasa por los servicios reales, con el usuario que corresponde a cada
 * operación, así la bitácora la generan ellos. No usar WithoutModelEvents: el
 * código público y la auditoría dependen de los eventos de los modelos.
 */
class DemostracionSeeder extends Seeder
{
    private const MOTIVO_ABIERTA = 'Demostración: almuerzo solidario';

    private const MOTIVO_CERRADA = 'Demostración: venta de empanadas';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemostracionSeeder solo corre en los entornos local y testing.');

            return;
        }

        $this->call(DesarrolloSeeder::class);

        if (Adhesion::withoutGlobalScopes()->whereIn('motivo', [self::MOTIVO_ABIERTA, self::MOTIVO_CERRADA])->exists()) {
            $this->command?->warn('Los datos de demostración ya existen. Para regenerarlos, volvé al estado limpio (ver README).');

            return;
        }

        $administrador = User::where('email', 'admin.a@example.test')->firstOrFail();
        $tesorero = User::where('email', 'tesorero.a@example.test')->firstOrFail();
        $encargado = User::where('email', 'retiro.a@example.test')->firstOrFail();

        try {
            // Adhesión cerrada por fecha: se crea y se compra con el reloj 40 días atrás,
            // porque los servicios no permiten comprar fuera de fecha_inicio y fecha_fin.
            Carbon::setTestNow(now()->subDays(40));
            $cerrada = $this->adhesion($administrador, self::MOTIVO_CERRADA, 15000, 20, now()->subDay(), now()->addDays(20));
            $this->comprar($cerrada, [1, 2, 3, 4], 1);
            $this->comprar($cerrada, [5, 6], 2);
        } finally {
            Carbon::setTestNow();
        }

        // Unidad extraordinaria registrada de forma retroactiva, ya cerrada la adhesión (RN-07).
        Auth::setUser($tesorero);
        app(UnidadExtraordinariaService::class)->registrar($cerrada);

        $abierta = $this->adhesion($administrador, self::MOTIVO_ABIERTA, 25000, 50, now()->subDays(7), now()->addDays(23));
        $this->comprar($abierta, [1, 2, 3], 3);
        $this->comprar($abierta, [10, 11], 4);
        $anulada = $this->comprar($abierta, [7], 5);
        $retirada = $this->comprar($abierta, [20, 21, 22], 6);

        Auth::setUser($tesorero);
        app(CompraService::class)->anular($anulada, 'Comprobante ilegible (dato de demostración).');

        Auth::setUser($encargado);
        app(RetiroService::class)->confirmar($retirada->codigo_qr);

        Auth::forgetUser();

        $this->command?->info('Datos de demostración creados en la Organización de ejemplo A.');
    }

    private function adhesion(User $administrador, string $motivo, int $precio, int $cantidad, Carbon $inicio, Carbon $fin): Adhesion
    {
        Auth::setUser($administrador);

        return app(AdhesionService::class)->crear([
            'motivo' => $motivo,
            'categoria' => config('adhesiones.categorias')[0],
            'fecha_inicio' => $inicio,
            'fecha_fin' => $fin,
            'precio_unitario' => $precio,
            'cantidad_unidades' => $cantidad,
        ]);
    }

    /**
     * Compra como un adherente sin cuenta: sin usuario autenticado.
     *
     * @param  array<int>  $numeros
     */
    private function comprar(Adhesion $adhesion, array $numeros, int $adherente): Compra
    {
        Auth::forgetUser();

        $token = app(ReservaService::class)->reservar($adhesion, $numeros);

        return app(CompraService::class)->confirmar($adhesion, $token, [
            'nombre' => "Adherente de ejemplo {$adherente}",
            'telefono' => sprintf('0000 000 %03d', $adherente),
            'correo' => "adherente{$adherente}@example.test",
        ], UploadedFile::fake()->createWithContent("comprobante-demostracion-{$adherente}.pdf", $this->comprobante($adherente)));
    }

    /**
     * PDF mínimo que se identifica como ficticio al abrirlo desde tesorería.
     */
    private function comprobante(int $adherente): string
    {
        $texto = "BT /F1 18 Tf 50 750 Td (Comprobante ficticio - datos de demostracion) Tj 0 -30 Td (Adherente de ejemplo {$adherente}) Tj ET";
        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($texto)." >>\nstream\n{$texto}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $posiciones = [];
        foreach ($objetos as $indice => $objeto) {
            $posiciones[] = strlen($pdf);
            $pdf .= ($indice + 1)." 0 obj\n{$objeto}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objetos) + 1)."\n0000000000 65535 f \n";
        foreach ($posiciones as $posicion) {
            $pdf .= sprintf("%010d 00000 n \n", $posicion);
        }

        return $pdf.'trailer << /Size '.(count($objetos) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}

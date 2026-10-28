<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\EstadoUnidad;
use App\Exceptions\AdhesionFueraDePeriodoException;
use App\Exceptions\CompraRetiradaException;
use App\Exceptions\CompraYaAnuladaException;
use App\Exceptions\MotivoAnulacionInvalidoException;
use App\Exceptions\ReservaVencidaException;
use App\Models\Adhesion;
use App\Models\Compra;
use App\Models\Unidad;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * confirmar() se usa desde rutas públicas: no depende del usuario autenticado y
 * filtra siempre por la adhesión indicada. Se quita solo el scope de organización;
 * el de SoftDeletes se mantiene. anular() lo usa un usuario autenticado y mantiene
 * el scope de organización (RN-05).
 */
class CompraService
{
    public const MAXIMO_MOTIVO_ANULACION = 500;

    public function __construct(private BitacoraService $bitacora) {}

    /**
     * Confirma la compra de las unidades reservadas con ese token.
     *
     * @param  array{nombre: string, telefono: string, correo: string}  $datos
     *
     * @throws AdhesionFueraDePeriodoException
     * @throws ReservaVencidaException
     */
    public function confirmar(Adhesion $adhesion, string $reservaToken, array $datos, UploadedFile $comprobante): Compra
    {
        if (! $adhesion->estaVigente()) {
            throw new AdhesionFueraDePeriodoException($adhesion);
        }

        $ruta = null;

        try {
            $compra = DB::transaction(function () use ($adhesion, $reservaToken, $datos, $comprobante, &$ruta) {
                $unidades = Unidad::withoutGlobalScope('organizacion')
                    ->where('adhesion_id', $adhesion->id)
                    ->where('reserva_token', $reservaToken)
                    ->where('estado', EstadoUnidad::Reservada->value)
                    ->lockForUpdate()
                    ->get();

                // Se devuelve null en vez de lanzar la excepción acá, para que la
                // liberación de las unidades vencidas se confirme y no se revierta.
                if ($unidades->isEmpty()) {
                    return null;
                }

                if ($unidades->contains(fn (Unidad $unidad) => $unidad->reservada_hasta?->isPast() ?? true)) {
                    $this->liberar($unidades->modelKeys());

                    return null;
                }

                $ruta = $comprobante->store("comprobantes/{$adhesion->id}", 'local');
                if ($ruta === false) {
                    throw new RuntimeException('No se pudo guardar el comprobante.');
                }

                $compra = Compra::create([
                    ...Arr::only($datos, ['nombre', 'telefono', 'correo']),
                    'organizacion_id' => $adhesion->organizacion_id,
                    'adhesion_id' => $adhesion->id,
                    'comprobante' => $ruta,
                    'codigo_qr' => $this->generarCodigoQr(),
                    'confirmada_en' => now(),
                ]);

                Unidad::withoutGlobalScope('organizacion')
                    ->whereKey($unidades->modelKeys())
                    ->update([
                        'estado' => EstadoUnidad::Vendida->value,
                        'compra_id' => $compra->id,
                        'reserva_token' => null,
                        'reservada_hasta' => null,
                    ]);

                // Sin datos del comprador: la bitácora no guarda datos personales.
                $this->bitacora->registrar(
                    AccionBitacora::CompraConfirmada, "Compra #{$compra->id} confirmada con {$unidades->count()} unidades",
                    $compra, $adhesion->organizacion_id, $adhesion->id, [
                        'compra_id' => $compra->id,
                        'cantidad_unidades' => $unidades->count(),
                        'numeros' => $unidades->pluck('numero')->sort()->values()->all(),
                    ],
                );

                return $compra;
            });
        } catch (Throwable $e) {
            // La transacción ya se revirtió; el archivo no, así que se borra a mano.
            if ($ruta) {
                Storage::disk('local')->delete($ruta);
            }

            throw $e;
        }

        if (! $compra) {
            throw new ReservaVencidaException;
        }

        return $compra;
    }

    /**
     * Anula la compra sin borrarla ni borrar su comprobante: guarda los números de
     * sus unidades y las devuelve a 'disponible' sin vínculo con la compra.
     *
     * @throws MotivoAnulacionInvalidoException
     * @throws CompraYaAnuladaException
     * @throws CompraRetiradaException
     */
    public function anular(Compra $compra, string $motivo): Compra
    {
        $motivo = trim($motivo);

        if ($motivo === '' || mb_strlen($motivo) > self::MAXIMO_MOTIVO_ANULACION) {
            throw new MotivoAnulacionInvalidoException(self::MAXIMO_MOTIVO_ANULACION);
        }

        return DB::transaction(function () use ($compra, $motivo) {
            $compra = Compra::whereKey($compra->getKey())->lockForUpdate()->firstOrFail();

            if ($compra->estaAnulada()) {
                throw new CompraYaAnuladaException;
            }

            if ($compra->estaRetirada()) {
                throw new CompraRetiradaException;
            }

            $unidades = $compra->unidades()->lockForUpdate()->get();

            // update() masivo no dispara los eventos de RegistraAuditoria: updated_by va a mano.
            Unidad::whereKey($unidades->modelKeys())->update([
                'estado' => EstadoUnidad::Disponible->value,
                'compra_id' => null,
                'updated_by' => Auth::id(),
            ]);

            $compra->unidades_anuladas = $unidades->pluck('numero')->sort()->values()->all();
            $compra->anulada_en = now();
            $compra->anulada_por = Auth::id();
            $compra->motivo_anulacion = $motivo;
            $compra->save();

            $this->bitacora->registrar(
                AccionBitacora::CompraAnulada, "Compra #{$compra->id} anulada por el tesorero",
                $compra, $compra->organizacion_id, $compra->adhesion_id,
                ['compra_id' => $compra->id, 'motivo' => $motivo],
            );

            return $compra;
        });
    }

    /**
     * Único en toda la plataforma, incluidas las compras eliminadas (RN-03, RNF-03).
     */
    private function generarCodigoQr(): string
    {
        do {
            $codigo = Str::random(40);
        } while (Compra::withoutGlobalScopes()->where('codigo_qr', $codigo)->exists());

        return $codigo;
    }

    /**
     * @param  array<int>  $ids
     */
    private function liberar(array $ids): void
    {
        Unidad::withoutGlobalScope('organizacion')
            ->whereKey($ids)
            ->update([
                'estado' => EstadoUnidad::Disponible->value,
                'reserva_token' => null,
                'reservada_hasta' => null,
            ]);
    }
}

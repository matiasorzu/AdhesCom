<?php

namespace App\Services;

use App\Enums\AccionBitacora;
use App\Enums\EstadoUnidad;
use App\Exceptions\CompraNoRetirableException;
use App\Exceptions\QrAnuladoException;
use App\Exceptions\QrInvalidoException;
use App\Exceptions\QrYaUtilizadoException;
use App\Models\Compra;
use App\Models\Unidad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Lo usa un usuario autenticado: a diferencia del flujo público, mantiene el
 * scope de organización, así un código de otra organización no se encuentra (RN-05).
 */
class RetiroService
{
    public function __construct(private BitacoraService $bitacora) {}

    /**
     * Devuelve la compra con sus unidades, sin modificar nada.
     *
     * @throws QrInvalidoException
     * @throws QrAnuladoException
     * @throws QrYaUtilizadoException
     */
    public function consultar(string $codigo): Compra
    {
        return $this->validar($this->buscar($codigo)->first())->load('unidades');
    }

    /**
     * Retira la compra completa: todas sus unidades a la vez (RN-03, RN-04).
     *
     * @throws QrInvalidoException
     * @throws QrAnuladoException
     * @throws QrYaUtilizadoException
     * @throws CompraNoRetirableException
     */
    public function confirmar(string $codigo): Compra
    {
        return DB::transaction(function () use ($codigo) {
            $compra = $this->validar($this->buscar($codigo)->lockForUpdate()->first());

            $unidades = $compra->unidades()->lockForUpdate()->get();

            if ($unidades->isEmpty() || $unidades->contains(fn (Unidad $unidad) => $unidad->estado !== EstadoUnidad::Vendida)) {
                throw new CompraNoRetirableException;
            }

            $compra->retirada_en = now();
            $compra->retirada_por = Auth::id();
            $compra->save();

            // update() masivo no dispara los eventos de RegistraAuditoria: updated_by va a mano.
            Unidad::whereKey($unidades->modelKeys())->update([
                'estado' => EstadoUnidad::Retirada->value,
                'updated_by' => Auth::id(),
            ]);

            $this->bitacora->registrar(
                AccionBitacora::RetiroConfirmado, "Retiro de la compra #{$compra->id} confirmado",
                $compra, $compra->organizacion_id, $compra->adhesion_id,
                ['compra_id' => $compra->id, 'cantidad_unidades' => $unidades->count()],
            );

            return $compra->load('unidades');
        });
    }

    private function buscar(string $codigo): Builder
    {
        $codigo = trim($codigo);

        // La collation de la columna ignora mayúsculas: el primer where usa el índice
        // y el BINARY exige la coincidencia exacta.
        return Compra::where('codigo_qr', $codigo)->whereRaw('BINARY codigo_qr = ?', [$codigo]);
    }

    private function validar(?Compra $compra): Compra
    {
        if (! $compra) {
            throw new QrInvalidoException;
        }

        if ($compra->estaAnulada()) {
            throw new QrAnuladoException;
        }

        if ($compra->estaRetirada()) {
            throw new QrYaUtilizadoException($compra->retirada_en);
        }

        return $compra;
    }
}

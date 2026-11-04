<?php

namespace App\Http\Controllers;

use App\Enums\EstadoSolicitud;
use App\Exceptions\SolicitudDuplicadaException;
use App\Exceptions\SolicitudNoAprobadaException;
use App\Exceptions\SolicitudYaRevisadaException;
use App\Models\SolicitudOrganizacion;
use App\Services\SolicitudOrganizacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Revisión de solicitudes de organización por el administrador de plataforma.
 * Solo traduce las excepciones de SolicitudOrganizacionService a avisos.
 */
class PlataformaController extends Controller
{
    public function __construct(private SolicitudOrganizacionService $servicio) {}

    public function solicitudes(): View
    {
        // El id desempata las que tienen la misma fecha.
        $pendientes = SolicitudOrganizacion::where('estado', EstadoSolicitud::Pendiente->value)->oldest()->oldest('id')->get();
        $revisadas = SolicitudOrganizacion::where('estado', '!=', EstadoSolicitud::Pendiente->value)
            ->with('revisadaPor')
            ->latest('revisada_en')
            ->latest('id')
            ->paginate(10);

        return view('plataforma.solicitudes', compact('pendientes', 'revisadas'));
    }

    public function solicitud(SolicitudOrganizacion $solicitud): View
    {
        $solicitud->load('revisadaPor', 'organizacionCreada');

        return view('plataforma.solicitud', compact('solicitud'));
    }

    // Se muestra en el navegador (imagen o PDF) para verificarla a mano antes de aprobar.
    public function nota(SolicitudOrganizacion $solicitud): StreamedResponse
    {
        abort_unless($solicitud->nota && Storage::disk('local')->exists($solicitud->nota), 404);

        return Storage::disk('local')->response($solicitud->nota);
    }

    public function aprobar(Request $request, SolicitudOrganizacion $solicitud): RedirectResponse
    {
        try {
            $resultado = $this->servicio->aprobar($solicitud, $request->user());
        } catch (SolicitudYaRevisadaException|SolicitudDuplicadaException $e) {
            return $this->volver($solicitud)->with('aviso', $e->getMessage());
        }

        $respuesta = $this->volver($solicitud)->with('exito', 'Solicitud aprobada: se creó la organización y su administrador.');

        return $resultado['correo_enviado'] ? $respuesta : $respuesta->with('correo_fallido',
            "No se pudo enviar el correo con las credenciales a {$solicitud->solicitante_correo}. La aprobación quedó registrada; usá «Reenviar credenciales» para intentarlo de nuevo.");
    }

    public function rechazar(Request $request, SolicitudOrganizacion $solicitud): RedirectResponse
    {
        try {
            $correoEnviado = $this->servicio->rechazar($solicitud, $request->user());
        } catch (SolicitudYaRevisadaException $e) {
            return $this->volver($solicitud)->with('aviso', $e->getMessage());
        }

        $respuesta = $this->volver($solicitud)->with('exito', 'Solicitud rechazada.');

        return $correoEnviado ? $respuesta : $respuesta->with('correo_fallido',
            "No se pudo enviar el correo de rechazo a {$solicitud->solicitante_correo}. El rechazo quedó registrado.");
    }

    public function reenviarCredenciales(SolicitudOrganizacion $solicitud): RedirectResponse
    {
        try {
            $correoEnviado = $this->servicio->reenviarCredenciales($solicitud);
        } catch (SolicitudNoAprobadaException $e) {
            return $this->volver($solicitud)->with('aviso', $e->getMessage());
        }

        return $correoEnviado
            ? $this->volver($solicitud)->with('exito', 'Se generó una nueva contraseña provisoria y se reenviaron las credenciales.')
            : $this->volver($solicitud)->with('correo_fallido',
                "No se pudo enviar el correo con las credenciales a {$solicitud->solicitante_correo}. Ya se generó una nueva contraseña provisoria; intentá reenviar de nuevo.");
    }

    private function volver(SolicitudOrganizacion $solicitud): RedirectResponse
    {
        return redirect()->route('plataforma.solicitud', $solicitud);
    }
}

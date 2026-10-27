<?php

namespace App\Enums;

enum AccionBitacora: string
{
    case AdhesionCreada = 'adhesion_creada';
    case AdhesionActualizada = 'adhesion_actualizada';
    case AdhesionEliminada = 'adhesion_eliminada';
    case CompraConfirmada = 'compra_confirmada';
    case CompraAnulada = 'compra_anulada';
    case RetiroConfirmado = 'retiro_confirmado';
    case UnidadExtraordinariaRegistrada = 'unidad_extraordinaria_registrada';
    case SolicitudCreada = 'solicitud_creada';
    case SolicitudAprobada = 'solicitud_aprobada';
    case SolicitudRechazada = 'solicitud_rechazada';
    case CredencialesReenviadas = 'credenciales_reenviadas';
    case UsuarioCreado = 'usuario_creado';
    case UsuarioDesactivado = 'usuario_desactivado';
    case UsuarioReactivado = 'usuario_reactivado';
    case PasswordCambiada = 'password_cambiada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::AdhesionCreada => 'Adhesión creada',
            self::AdhesionActualizada => 'Adhesión actualizada',
            self::AdhesionEliminada => 'Adhesión eliminada',
            self::CompraConfirmada => 'Compra confirmada',
            self::CompraAnulada => 'Compra anulada',
            self::RetiroConfirmado => 'Retiro confirmado',
            self::UnidadExtraordinariaRegistrada => 'Unidad extraordinaria registrada',
            self::SolicitudCreada => 'Solicitud de organización creada',
            self::SolicitudAprobada => 'Solicitud de organización aprobada',
            self::SolicitudRechazada => 'Solicitud de organización rechazada',
            self::CredencialesReenviadas => 'Credenciales reenviadas',
            self::UsuarioCreado => 'Usuario creado',
            self::UsuarioDesactivado => 'Usuario desactivado',
            self::UsuarioReactivado => 'Usuario reactivado',
            self::PasswordCambiada => 'Contraseña cambiada',
        };
    }
}

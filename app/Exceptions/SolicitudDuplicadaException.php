<?php

namespace App\Exceptions;

use DomainException;

/**
 * Ya hay una solicitud pendiente, una organización o un usuario con esos datos (RN-08).
 * $campo indica qué dato del formulario está repetido.
 */
class SolicitudDuplicadaException extends DomainException
{
    private function __construct(string $mensaje, public readonly string $campo)
    {
        parent::__construct($mensaje);
    }

    public static function correoPendiente(): self
    {
        return new self('Ya hay una solicitud pendiente con ese correo.', 'solicitante_correo');
    }

    public static function organizacionPendiente(): self
    {
        return new self('Ya hay una solicitud pendiente para una organización con ese nombre.', 'organizacion_nombre');
    }

    public static function organizacionExistente(): self
    {
        return new self('Ya existe una organización con ese nombre.', 'organizacion_nombre');
    }

    public static function correoRegistrado(): self
    {
        return new self('Ese correo ya está registrado en la plataforma.', 'solicitante_correo');
    }
}

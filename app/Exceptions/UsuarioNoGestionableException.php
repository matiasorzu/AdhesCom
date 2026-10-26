<?php

namespace App\Exceptions;

use DomainException;

/**
 * El administrador no puede gestionar ese usuario.
 * $deOtraOrganizacion permite responder 404 sin revelar que el usuario existe.
 */
class UsuarioNoGestionableException extends DomainException
{
    private function __construct(string $mensaje, public readonly bool $deOtraOrganizacion = false)
    {
        parent::__construct($mensaje);
    }

    public static function sinPermiso(): self
    {
        return new self('Solo un administrador de organización puede gestionar usuarios.');
    }

    public static function deOtraOrganizacion(): self
    {
        return new self('El usuario no pertenece a tu organización.', true);
    }

    public static function rolNoGestionable(): self
    {
        return new self('Solo se pueden gestionar usuarios con rol Tesorero o Encargado de retiro.');
    }

    public static function propioUsuario(): self
    {
        return new self('No podés gestionar tu propio usuario.');
    }
}

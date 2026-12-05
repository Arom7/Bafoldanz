<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * El ticket no tiene clases disponibles para consumir la marca solicitada.
 */
class InsufficientCreditsException extends ValidationException
{
    /**
     * Error de validación asociado al tipo de asistencia.
     */
    public static function forType(): self
    {
        return self::withMessages([
            'attendance_type_code' => 'El ticket no tiene clases disponibles.',
        ]);
    }
}

<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * El ticket ya tiene una falta justificada pendiente de resolución.
 */
class JustificationAlreadyPendingException extends ValidationException
{
    /**
     * Error de validación asociado al tipo de asistencia.
     */
    public static function forTicket(): self
    {
        return self::withMessages([
            'attendance_type_code' => 'El ticket ya tiene una falta justificada pendiente.',
        ]);
    }
}

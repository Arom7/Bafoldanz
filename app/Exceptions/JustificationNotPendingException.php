<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * La falta justificada indicada no existe, no pertenece al ticket o ya
 * fue resuelta por una reposición o un seguimiento.
 */
class JustificationNotPendingException extends ValidationException
{
    /**
     * Error de validación asociado a la referencia de la `J`.
     */
    public static function forTicket(): self
    {
        return self::withMessages([
            'makeup_attendance_id' => 'La falta justificada indicada no está pendiente para este ticket.',
        ]);
    }
}

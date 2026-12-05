<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * El ticket ya tiene una marca de clase para la fecha indicada.
 */
class AttendanceAlreadyMarkedException extends ValidationException
{
    /**
     * Error de validación asociado al campo `date`.
     */
    public static function forDate(): self
    {
        return self::withMessages([
            'date' => 'Este ticket ya tiene una marca para esa fecha.',
        ]);
    }
}

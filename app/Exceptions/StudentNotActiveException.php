<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * No se puede registrar un pago para un alumno que no está activo.
 */
class StudentNotActiveException extends ValidationException
{
    public static function forPayment(): self
    {
        return self::withMessages([
            'ticket_id' => 'No se puede registrar un pago para un bailarín retirado.',
        ]);
    }
}

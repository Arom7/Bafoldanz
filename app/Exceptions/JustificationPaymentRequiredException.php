<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * No existe un pago vigente con `paid_at` anterior o igual a la falta.
 */
class JustificationPaymentRequiredException extends ValidationException
{
    /**
     * Error de validación asociado a la fecha de la falta.
     */
    public static function forDate(): self
    {
        return self::withMessages([
            'date' => 'No hay un pago vigente que respalde la falta justificada.',
        ]);
    }
}

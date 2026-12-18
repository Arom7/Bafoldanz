<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * El mes solicitado no es válido para registrar el pago: es futuro o queda
 * fuera de la ventana de cobro del alumno.
 */
class PaymentMonthNotAllowedException extends ValidationException
{
    public static function future(): self
    {
        return self::withMessages([
            'month' => 'No se pueden registrar pagos de meses futuros.',
        ]);
    }

    public static function outsideWindow(): self
    {
        return self::withMessages([
            'month' => 'El mes seleccionado está fuera de la ventana de cobro del bailarín.',
        ]);
    }
}

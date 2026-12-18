<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * Ya existe un pago vigente para el ticket y mes indicados.
 */
class PaymentAlreadyRegisteredException extends ValidationException
{
    public static function forMonth(): self
    {
        return self::withMessages([
            'month' => 'El bailarín ya tiene un pago vigente registrado para ese mes.',
        ]);
    }
}

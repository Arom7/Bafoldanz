<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * El pago ya fue anulado anteriormente.
 */
class PaymentAlreadyVoidedException extends ValidationException
{
    public static function forPayment(): self
    {
        return self::withMessages([
            'payment' => 'Este pago ya fue anulado.',
        ]);
    }
}

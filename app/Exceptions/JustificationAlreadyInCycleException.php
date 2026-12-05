<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * Ya existe una falta justificada en el ciclo del pago vigente.
 */
class JustificationAlreadyInCycleException extends ValidationException
{
    /**
     * Error de validación asociado al tipo de asistencia.
     */
    public static function forPayment(): self
    {
        return self::withMessages([
            'attendance_type_code' => 'Ya existe una falta justificada en el ciclo de pago vigente.',
        ]);
    }
}

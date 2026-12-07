<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * La reposición está fuera de la ventana permitida por el vencimiento
 * de la falta justificada.
 */
class JustificationWindowException extends ValidationException
{
    /**
     * La fecha de la reposición supera `expired_at`.
     */
    public static function dateAfterExpiration(): self
    {
        return self::withMessages([
            'date' => 'La reposición no puede ser posterior al vencimiento de la falta justificada.',
        ]);
    }

    /**
     * Se intentó registrar después de las 21:00 del día de vencimiento.
     */
    public static function deadlinePassed(): self
    {
        return self::withMessages([
            'date' => 'El plazo de reposición terminó a las 21:00 del día de vencimiento.',
        ]);
    }
}

<?php

namespace App\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * La marca indicada no puede corregirse por su naturaleza o por el estado
 * de su reserva.
 */
class AttendanceNotCorrectableException extends ValidationException
{
    /**
     * Solo las marcas de clase (`session`) se corrigen; los seguimientos
     * automáticos (`followup`) no.
     */
    public static function forRecordKind(): self
    {
        return self::withMessages([
            'attendance' => 'Solo se pueden corregir marcas de clase.',
        ]);
    }

    /**
     * La reposición (`R`) se gestiona desde el flujo de reposición, no como
     * una corrección de tipo.
     */
    public static function forMakeup(): self
    {
        return self::withMessages([
            'attendance_type_code' => 'La reposición no se corrige desde este formulario.',
        ]);
    }

    /**
     * Una `J` ya resuelta o cerrada conserva su resultado y no se reescribe.
     */
    public static function forResolvedJustification(): self
    {
        return self::withMessages([
            'attendance_type_code' => 'La falta justificada ya fue resuelta y no se puede corregir.',
        ]);
    }

    /**
     * La corrección debe cambiar el tipo de la marca.
     */
    public static function sameType(): self
    {
        return self::withMessages([
            'attendance_type_code' => 'La marca ya tiene ese tipo de asistencia.',
        ]);
    }

    /**
     * La reposición no se usa como tipo destino de una corrección.
     */
    public static function forMakeupTarget(): self
    {
        return self::withMessages([
            'attendance_type_code' => 'La reposición se registra desde el flujo de reposición, no como corrección.',
        ]);
    }
}

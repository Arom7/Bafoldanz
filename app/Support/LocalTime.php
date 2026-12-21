<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Fecha y hora de negocio en la zona horaria de la aplicación
 * (`America/La_Paz`). Evita usar la hora del servidor o UTC directamente.
 */
final class LocalTime
{
    public static function now(): Carbon
    {
        return Carbon::now(config('app.timezone'));
    }

    public static function today(): string
    {
        return self::now()->toDateString();
    }

    public static function currentMonth(): Carbon
    {
        return self::now()->startOfMonth();
    }

    public static function currentMonthKey(): string
    {
        return self::now()->format('Y-m');
    }
}

<?php

use Illuminate\Support\Facades\Schedule;

// Cierre diario de faltas justificadas vencidas (21:00 de Bolivia).
Schedule::command('attendance:close-expired')
    ->dailyAt('21:00')
    ->timezone('America/La_Paz');

// Baja automática por inactividad. Se ejecuta después del cierre de `J`
// para que cualquier justificación vencida ya esté resuelta.
Schedule::command('students:retire-inactive')
    ->dailyAt('21:00')
    ->timezone('America/La_Paz');

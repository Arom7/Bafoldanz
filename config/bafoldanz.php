<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Reglas numéricas del dominio
    |--------------------------------------------------------------------------
    |
    | Fuente única de los valores operativos que comparten Services, comandos y
    | documentación. Las reglas que los explican viven en docs/01-contexto-negocio.md.
    |
    */

    // Días calendario sin actividad antes de la baja automática.
    'inactivity_days' => 15,

    // Días calendario de vigencia de una falta justificada (J).
    'makeup_days' => 15,

    // Hora de corte diaria en la zona horaria de la app (21:00).
    'deadline_hour' => 21,

];

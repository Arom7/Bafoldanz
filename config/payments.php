<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Directora que cobra (provisional)
    |--------------------------------------------------------------------------
    |
    | Mientras la autenticación (Fase 3) no esté implementada, los pagos se
    | registran con este usuario de prueba. En Fase 3 se reemplaza por el
    | usuario autenticado en un único punto del controlador.
    |
    */

    'received_by_id' => (int) env('PAYMENTS_RECEIVED_BY_ID', 1),

];

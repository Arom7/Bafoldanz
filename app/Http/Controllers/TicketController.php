<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexTicketRequest;
use Illuminate\View\View;

/**
 * Listado de tickets. En F1-03 solo expone la ruta base; el saldo y el
 * historial se agregan en los slices de la Fase 2.
 */
class TicketController extends Controller
{
    /**
     * Vista base del listado de tickets.
     */
    public function index(IndexTicketRequest $request): View
    {
        return view('tickets.index', [
            'filters' => $request->validated(),
        ]);
    }
}

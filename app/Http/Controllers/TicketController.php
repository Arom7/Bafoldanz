<?php

namespace App\Http\Controllers;

use App\Http\Requests\ShowTicketRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\View\View;

/**
 * Detalle de un ticket con saldo e historial de marcas. Se abre desde el
 * pase de lista y regresa a él conservando el contexto.
 */
class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    /**
     * Detalle de un ticket: alumno, saldo y marcas.
     */
    public function show(ShowTicketRequest $request, Ticket $ticket): View
    {
        return view('tickets.show', [
            'ticket' => $this->tickets->detail($ticket),
            'returnContext' => $request->returnContext(),
        ]);
    }
}

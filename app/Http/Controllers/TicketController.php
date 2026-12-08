<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexTicketRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\View\View;

/**
 * Listado y detalle de tickets con saldo e historial de marcas.
 */
class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    /**
     * Listado de tickets con saldo y estado del alumno.
     */
    public function index(IndexTicketRequest $request): View
    {
        $filters = $request->validated();

        return view('tickets.index', [
            'tickets' => $this->tickets->paginate($filters),
            'filters' => $filters,
        ]);
    }

    /**
     * Detalle de un ticket: alumno, saldo y marcas.
     */
    public function show(Ticket $ticket): View
    {
        return view('tickets.show', [
            'ticket' => $this->tickets->detail($ticket),
        ]);
    }
}

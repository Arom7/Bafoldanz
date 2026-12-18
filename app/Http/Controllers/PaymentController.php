<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /**
     * Formulario de registro de una mensualidad.
     */
    public function create(Request $request): View
    {
        return view('payments.create', [
            'students' => $this->payments->registerableStudents(),
            'selectedStudentId' => (string) $request->query('student_id', ''),
            'defaultMonth' => Carbon::now(PaymentService::TIMEZONE)->format('Y-m'),
            'methods' => Payment::METHODS,
        ]);
    }

    /**
     * Registra la mensualidad y renueva el ticket.
     */
    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $this->payments->register(
            $request->safe()->only(['ticket_id', 'month', 'method'])
        );

        return redirect()
            ->route('students.index')
            ->with('success', 'Pago registrado');
    }
}

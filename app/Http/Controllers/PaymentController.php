<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexPaymentRequest;
use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\VoidPaymentRequest;
use App\Models\Payment;
use App\Services\FilterOptionsService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private FilterOptionsService $filterOptions
    ) {}

    /**
     * Listado de pagos: estado del mes, totales e historial reciente.
     */
    public function index(IndexPaymentRequest $request): View
    {
        $filters = $request->validated();
        $month = $this->payments->resolveMonth($filters['month'] ?? null);
        $filters['month'] = $month;

        $options = $this->filterOptions->forListings($filters['branch_id'] ?? null);

        return view('payments.index', [
            'students' => $this->payments->paginate($filters),
            'summary' => $this->payments->monthSummary($month),
            'recentPayments' => $this->payments->recentPayments(),
            'filters' => $filters,
            'branches' => $options['branches'],
            'groups' => $options['groups'],
        ]);
    }

    /**
     * Formulario de registro de una mensualidad.
     */
    public function create(Request $request): View
    {
        return view('payments.create', [
            'students' => $this->payments->registerableStudents(),
            'selectedStudentId' => (string) $request->query('student_id', ''),
            'defaultMonth' => Carbon::now(config('app.timezone'))->format('Y-m'),
            'methods' => Payment::METHODS,
        ]);
    }

    /**
     * Registra la mensualidad y renueva el ticket.
     */
    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $payment = $this->payments->register(
            $request->safe()->only(['ticket_id', 'month', 'method'])
        );

        return redirect()
            ->route('payments.index', ['month' => $payment->month])
            ->with('success', 'Pago registrado');
    }

    /**
     * Anula la mensualidad y aplica sus efectos sobre ticket y alumno.
     */
    public function void(VoidPaymentRequest $request, Payment $payment): RedirectResponse
    {
        $payment = $this->payments->void($payment, $request->validated('void_reason'));

        return redirect()
            ->route('payments.index', ['month' => $payment->month])
            ->with('success', 'Pago anulado');
    }
}

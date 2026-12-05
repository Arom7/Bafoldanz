<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexAttendanceRequest;
use App\Http\Requests\StoreAttendanceRequest;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pase de lista: consulta base y registro de marcas de asistencia.
 */
class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendances) {}

    /**
     * Vista base de asistencia del día.
     */
    public function index(IndexAttendanceRequest $request): View
    {
        return view('attendance.index', [
            'filters' => $request->validated(),
        ]);
    }

    /**
     * Registra una marca de asistencia para el ticket indicado.
     */
    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $attendance = $this->attendances->register($request->validated());

        return redirect()
            ->route('attendance.index', ['date' => $attendance->date->toDateString()])
            ->with('success', 'Asistencia registrada');
    }
}

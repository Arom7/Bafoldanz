<?php

namespace App\Http\Controllers;

use App\Http\Requests\CorrectAttendanceRequest;
use App\Http\Requests\IndexAttendanceRequest;
use App\Http\Requests\StoreAttendanceRequest;
use App\Models\Attendance;
use App\Services\AttendanceService;
use App\Services\FilterOptionsService;
use App\Support\LocalTime;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pase de lista: consulta base, registro y corrección de marcas.
 */
class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendances,
        private readonly FilterOptionsService $filterOptions,
    ) {}

    /**
     * Pase de lista del día: alumnos activos con saldo y marcas.
     */
    public function index(IndexAttendanceRequest $request): View
    {
        $filters = $request->validated();
        $filters['date'] ??= LocalTime::today();
        $options = $this->filterOptions->forAttendance($filters['branch_id'] ?? null);

        return view('attendance.index', [
            'students' => $this->attendances->roster($filters),
            'groups' => $options['groups'],
            'branches' => $options['branches'],
            'filters' => $filters,
        ]);
    }

    /**
     * Registra una marca de asistencia para el ticket indicado.
     */
    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $attendance = $this->attendances->register(
            $request->safe()->only(['ticket_id', 'date', 'attendance_type_code', 'makeup_attendance_id'])
        );

        return redirect()
            ->route('attendance.index', [
                ...$request->attendanceFilterContext(),
                'date' => $attendance->date->toDateString(),
            ])
            ->with('success', 'Asistencia registrada');
    }

    /**
     * Corrige el tipo de una marca y ajusta el saldo del ticket.
     */
    public function correct(CorrectAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $corrected = $this->attendances->correct(
            $attendance,
            $request->safe()->only(['attendance_type_code'])
        );

        return redirect()
            ->route('attendance.index', [
                ...$request->attendanceFilterContext(),
                'date' => $corrected->date->toDateString(),
            ])
            ->with('success', 'Asistencia corregida');
    }
}

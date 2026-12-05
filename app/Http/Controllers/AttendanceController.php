<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexAttendanceRequest;
use Illuminate\View\View;

/**
 * Pase de lista. En F1-03 solo expone la ruta base; el registro y la
 * consulta de marcas llegan en los slices de la Fase 2.
 */
class AttendanceController extends Controller
{
    /**
     * Vista base de asistencia del día.
     */
    public function index(IndexAttendanceRequest $request): View
    {
        return view('attendance.index', [
            'filters' => $request->validated(),
        ]);
    }
}

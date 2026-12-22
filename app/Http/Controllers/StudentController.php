<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexStudentRequest;
use App\Http\Requests\StudentRequest;
use App\Http\Requests\ToggleStudentRequest;
use App\Models\Payment;
use App\Models\Student;
use App\Services\FilterOptionsService;
use App\Services\StudentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(
        private readonly StudentService $students,
        private readonly FilterOptionsService $filterOptions
    ) {}

    /**
     * Listado de alumnos: filtros, orden y paginación server-side.
     */
    public function index(IndexStudentRequest $request): View
    {
        $filters = $request->validated();
        $options = $this->filterOptions->forListings($filters['branch_id'] ?? null);

        return view('students.index', [
            'students' => $this->students->paginate($filters),
            'filters' => $filters,
            'branches' => $options['branches'],
            'groups' => $options['groups'],
        ]);
    }

    /**
     * Formulario de alta de alumno.
     */
    public function create(): View
    {
        return view('students.create', [
            'groups' => $this->students->activeGroups(),
            'methods' => Payment::METHODS,
        ]);
    }

    /**
     * Persiste el alumno y su inscripción.
     */
    public function store(StudentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $method = $data['method'];
        unset($data['method']);

        $this->students->create($data, $method);

        return redirect()
            ->route('students.index')
            ->with('success', 'Bailarín agregado');
    }

    /**
     * Formulario de edición del bailarín.
     */
    public function edit(Student $student): View
    {
        return view('students.edit', [
            'student' => $student->load('registration.group'),
            'groups' => $this->students->activeGroups(),
        ]);
    }

    /**
     * Actualiza los datos y el grupo del bailarín.
     */
    public function update(StudentRequest $request, Student $student): RedirectResponse
    {
        $this->students->update($student, $request->validated());

        return redirect()
            ->route('students.index')
            ->with('success', 'Bailarín actualizado');
    }

    /**
     * Formulario de reactivación: se renegocia la mensualidad y el grupo.
     */
    public function reactivate(Student $student): View
    {
        return view('students.reactivate', [
            'student' => $student->load('registration.group'),
            'groups' => $this->students->activeGroups(),
        ]);
    }

    /**
     * Retira o reactiva al bailarín.
     */
    public function toggle(ToggleStudentRequest $request, Student $student): RedirectResponse
    {
        $this->students->toggle($student, $request->validated());

        return redirect()
            ->route('students.index')
            ->with('success', $request->input('action') === 'retire' ? 'Bailarín retirado' : 'Bailarín reactivado');
    }
}

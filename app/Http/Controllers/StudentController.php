<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexStudentRequest;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\ToggleStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(private readonly StudentService $students) {}

    /**
     * Listado de alumnos: filtros, orden y paginación server-side.
     */
    public function index(IndexStudentRequest $request): View
    {
        $filters = $request->validated();
        $options = $this->students->filterOptions();

        return view('students.index', [
            'students' => $this->students->paginate($filters),
            'filters' => $filters,
            'branches' => $options['branches'],
            'groupTypes' => $options['group_types'],
        ]);
    }

    /**
     * Formulario de alta de alumno.
     */
    public function create(): View
    {
        $options = $this->students->formOptions();

        return view('students.create', [
            'groups' => $options['groups'],
        ]);
    }

    /**
     * Persiste el alumno y su inscripción.
     */
    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $this->students->create($request->validated());

        return redirect()
            ->route('students.index')
            ->with('success', 'Bailarín agregado');
    }

    /**
     * Formulario de edición del bailarín.
     */
    public function edit(Student $student): View
    {
        $options = $this->students->formOptions();

        return view('students.edit', [
            'student' => $student->load('registration.group'),
            'groups' => $options['groups'],
        ]);
    }

    /**
     * Actualiza los datos y el grupo del bailarín.
     */
    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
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
        $options = $this->students->formOptions();

        return view('students.reactivate', [
            'student' => $student->load('registration.group'),
            'groups' => $options['groups'],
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

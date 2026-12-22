<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesStudentData;
use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta de un alumno: datos personales, grupo y tarifa.
 */
class StudentRequest extends FormRequest
{
    use ValidatesStudentData;

    /**
     * Cualquier visitante puede dar de alta en esta fase (auth en F3).
     */
    public function authorize(): bool
    {
        return $this->studentAuthorize();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(
            [
                // Solo el alta registra el primer pago; la edición no cobra.
                'method' => [
                    Rule::requiredIf($this->routeIs('students.store')),
                    'string',
                    Rule::in(Payment::METHODS),
                ],
            ],
            $this->studentRules()
        );
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'method.required' => 'Selecciona el método de pago.',
            'method.in' => 'El método de pago seleccionado no es válido.',
        ] + $this->studentMessages();
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro de una marca de asistencia. En F2-01 solo se aceptan los tipos
 * básicos; `J` y `R` llegan con sus propios slices.
 */
class StoreAttendanceRequest extends FormRequest
{
    /**
     * Cualquier visitante puede registrar en esta fase (auth en F3).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ticket_id' => ['required', 'integer', 'exists:tickets,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'attendance_type_code' => ['required', 'string', Rule::in(['P', 'F', 'H', 'S'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attendance_type_code.in' => 'En esta fase solo se pueden registrar las marcas P, F, H y S.',
        ];
    }
}

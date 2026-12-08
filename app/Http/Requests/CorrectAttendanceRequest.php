<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Corrección del tipo de una marca de clase existente. La reposición (`R`)
 * queda fuera: se registra desde su propio flujo con la `J` que resuelve.
 */
class CorrectAttendanceRequest extends FormRequest
{
    /**
     * Cualquier visitante puede corregir en esta fase (auth en F3).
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
            'attendance_type_code' => ['required', 'string', Rule::in(['P', 'F', 'J', 'H', 'S'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attendance_type_code.in' => 'La corrección debe ser P, F, J, H o S.',
        ];
    }
}

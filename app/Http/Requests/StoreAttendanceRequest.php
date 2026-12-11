<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAttendanceFilters;
use App\Models\AttendanceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro de una marca de asistencia. Se aceptan los seis tipos; la
 * reposición (`R`) exige la referencia de la falta justificada que resuelve.
 */
class StoreAttendanceRequest extends FormRequest
{
    use ValidatesAttendanceFilters;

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
            'attendance_type_code' => ['required', 'string', Rule::in(AttendanceType::CODES)],
            'makeup_attendance_id' => [
                Rule::requiredIf(fn (): bool => $this->input('attendance_type_code') === 'R'),
                'nullable',
                'integer',
                'exists:attendances,id',
            ],
        ] + $this->attendanceFilterRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'attendance_type_code.in' => 'El tipo de asistencia debe ser P, F, J, R, H o S.',
            'makeup_attendance_id.required' => 'La reposición requiere la falta justificada que resuelve.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAttendanceFilters;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros base del pase de lista. Todos los parámetros son opcionales;
 * la lógica de consulta se implementa en F2-05.
 */
class IndexAttendanceRequest extends FormRequest
{
    use ValidatesAttendanceFilters;

    /**
     * Cualquier visitante puede consultar en esta fase (auth en F3).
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
            'date' => ['nullable', 'date_format:Y-m-d'],
        ] + $this->attendanceFilterRules();
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros base del pase de lista. Todos los parámetros son opcionales;
 * la lógica de consulta se implementa en F2-05.
 */
class IndexAttendanceRequest extends FormRequest
{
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
            'search' => ['nullable', 'string', 'max:100'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'group_id' => ['nullable', 'integer', 'exists:groups,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

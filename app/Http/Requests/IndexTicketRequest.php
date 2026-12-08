<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado de tickets. Todos los parámetros son opcionales
 * y se validan antes de llegar al Service.
 */
class IndexTicketRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['active', 'retired'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

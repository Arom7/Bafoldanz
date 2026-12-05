<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtros base del listado de tickets. Todos los parámetros son opcionales;
 * la lógica de consulta se implementa en F2-06.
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
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Support\LocalTime;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Filtros del listado de pagos. Todos los parámetros son opcionales;
 * el mes se interpreta en la zona horaria de negocio (America/La_Paz).
 */
class IndexPaymentRequest extends FormRequest
{
    /**
     * Cualquier visitante puede consultar el listado en esta fase (auth en F3).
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
            'month' => [
                'nullable',
                'string',
                'date_format:Y-m',
                'regex:/^\d{4}-(0[1-9]|1[0-2])$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
                        return;
                    }

                    $month = Carbon::createFromFormat('!Y-m', $value, config('app.timezone'));
                    $currentMonth = LocalTime::currentMonth();

                    if ($month->startOfMonth()->greaterThan($currentMonth)) {
                        $fail('No se pueden consultar meses futuros.');
                    }
                },
            ],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['paid', 'pending'])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'group_id' => ['nullable', 'integer', 'exists:groups,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'month.date_format' => 'El mes debe tener el formato AAAA-MM.',
            'month.regex' => 'El mes debe tener el formato AAAA-MM.',
            'search.max' => 'La búsqueda no puede superar los 100 caracteres.',
            'status.in' => 'El estado seleccionado no es válido.',
            'branch_id.exists' => 'La sede seleccionada no existe.',
            'group_id.exists' => 'El grupo seleccionado no existe.',
            'page.min' => 'La página debe ser mayor o igual a 1.',
        ];
    }
}

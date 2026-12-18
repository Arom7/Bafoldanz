<?php

namespace App\Http\Requests;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Registro de una mensualidad. El monto y la directora que cobra se resuelven
 * en el backend; el mes debe ser actual o anterior dentro de la ventana de
 * cobro (se valida en el Service).
 */
class StorePaymentRequest extends FormRequest
{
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
            'month' => ['required', 'string', 'date_format:Y-m', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'method' => ['required', 'string', Rule::in(Payment::METHODS)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ticket_id.required' => 'Selecciona un bailarín.',
            'ticket_id.exists' => 'El bailarín seleccionado no existe.',
            'month.required' => 'Indica el mes que se está cobrando.',
            'month.date_format' => 'El mes debe tener el formato AAAA-MM.',
            'month.regex' => 'El mes debe tener el formato AAAA-MM.',
            'method.required' => 'Selecciona el método de pago.',
            'method.in' => 'El método de pago seleccionado no es válido.',
        ];
    }
}

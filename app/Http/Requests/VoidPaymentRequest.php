<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Anulación de un pago. El motivo es opcional y de máximo 255 caracteres.
 */
class VoidPaymentRequest extends FormRequest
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
            'void_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'void_reason.string' => 'El motivo de anulación debe ser texto.',
            'void_reason.max' => 'El motivo de anulación no puede superar los 255 caracteres.',
        ];
    }
}

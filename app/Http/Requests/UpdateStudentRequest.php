<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesStudentData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Edición de un alumno: mismos datos que el alta, sin cambiar su estado.
 */
class UpdateStudentRequest extends FormRequest
{
    use ValidatesStudentData;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->studentRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->studentMessages();
    }
}

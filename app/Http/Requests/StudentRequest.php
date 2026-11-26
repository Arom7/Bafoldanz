<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesStudentData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Alta de un alumno: datos personales, grupo y tarifa.
 */
class StudentRequest extends FormRequest
{
    use ValidatesStudentData;

    /**
     * Cualquier visitante puede dar de alta en esta fase (auth en F3).
     */
    public function authorize(): bool
    {
        return $this->studentAuthorize();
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

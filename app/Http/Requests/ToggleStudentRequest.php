<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesStudentData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Retiro y reactivación de un bailarín.
 * La reactivación renegocia mensualidad, día de cobro, promoción y grupo.
 */
class ToggleStudentRequest extends FormRequest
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
        $rules = ['action' => ['required', Rule::in(['retire', 'reactivate'])]];

        if ($this->input('action') === 'reactivate') {
            $studentRules = $this->studentRules();
            unset($studentRules['name']);

            $rules += $studentRules;
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => 'Indica la acción a realizar.',
            'action.in' => 'La acción seleccionada no es válida.',
        ] + $this->studentMessages();
    }
}

<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

/**
 * Reglas compartidas por el alta y la edición de bailarines.
 * El grupo debe pertenecer a la sucursal enviada y estar activo.
 */
trait ValidatesStudentData
{
    /**
     * @return array<string, mixed>
     */
    protected function studentRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')],
            'group_id' => [
                'required',
                'integer',
                Rule::exists('groups', 'id')->where(function ($query): void {
                    $query->where('branch_id', $this->input('branch_id'))
                        ->where('is_active', true);
                }),
            ],
            'fee' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'payment_day' => ['required', 'integer', 'between:1,28'],
            'is_promo' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function studentMessages(): array
    {
        return [
            'name.required' => 'El nombre del bailarín es obligatorio.',
            'name.max' => 'El nombre no puede superar los 120 caracteres.',
            'branch_id.required' => 'Selecciona una sucursal.',
            'branch_id.exists' => 'La sucursal seleccionada no existe.',
            'group_id.required' => 'Selecciona un grupo.',
            'group_id.exists' => 'El grupo no pertenece a la sucursal seleccionada o no está activo.',
            'fee.required' => 'Ingresa la mensualidad.',
            'fee.numeric' => 'La mensualidad debe ser un número.',
            'fee.min' => 'La mensualidad no puede ser negativa.',
            'fee.max' => 'La mensualidad es demasiado alta.',
            'payment_day.required' => 'Ingresa el día fijo de pago.',
            'payment_day.integer' => 'El día de pago debe ser un número entero.',
            'payment_day.between' => 'El día de pago debe estar entre 1 y 28.',
            'is_promo.boolean' => 'La tarifa promocional no es válida.',
        ];
    }
}

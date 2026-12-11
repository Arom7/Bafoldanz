<?php

namespace App\Http\Requests\Concerns;

/**
 * Contexto de filtros del pase de lista que las acciones de asistencia deben
 * validar y conservar al redirigir de vuelta a `attendance.index`.
 *
 * No incluye `date`: el índice lo valida por su cuenta y las acciones lo
 * derivan de la marca registrada o corregida.
 */
trait ValidatesAttendanceFilters
{
    /**
     * Reglas de sede, grupo, búsqueda y página.
     *
     * @return array<string, array<int, string>>
     */
    protected function attendanceFilterRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'group_id' => ['nullable', 'integer', 'exists:groups,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * Filtros validados y no vacíos para reconstruir la URL de retorno.
     *
     * @return array<string, int|string>
     */
    public function attendanceFilterContext(): array
    {
        return array_filter([
            'search' => $this->validated('search'),
            'branch_id' => $this->validated('branch_id'),
            'group_id' => $this->validated('group_id'),
            'page' => $this->validated('page'),
        ], fn (int|string|null $value): bool => $value !== null && $value !== '');
    }
}

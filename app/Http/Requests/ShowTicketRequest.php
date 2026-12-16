<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAttendanceFilters;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Contexto del pase de lista con el que se abre el detalle de un ticket.
 *
 * El detalle solo lo usa para reconstruir el botón «Volver». Si el contexto
 * no es válido, se regresa al pase de lista con el error visible en el modal
 * del layout.
 */
class ShowTicketRequest extends FormRequest
{
    use ValidatesAttendanceFilters;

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
            'date' => ['nullable', 'date_format:Y-m-d'],
        ] + $this->attendanceFilterRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.date_format' => 'La fecha del pase de lista no es válida.',
            'branch_id.exists' => 'La sede del pase de lista no existe.',
            'group_id.exists' => 'El grupo del pase de lista no existe.',
            'search.max' => 'La búsqueda del pase de lista no puede superar los 100 caracteres.',
            'page.min' => 'La página del pase de lista no es válida.',
        ];
    }

    /**
     * Filtros validados y no vacíos, incluida la fecha, para volver al pase
     * de lista exactamente donde estaba el usuario.
     *
     * @return array<string, int|string>
     */
    public function returnContext(): array
    {
        $date = $this->validated('date');

        return [
            ...$this->attendanceFilterContext(),
            ...($date !== null && $date !== '' ? ['date' => $date] : []),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('attendance.index');
    }
}

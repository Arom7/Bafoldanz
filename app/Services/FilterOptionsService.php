<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Selectores de sede y grupo compartidos por los listados.
 */
class FilterOptionsService
{
    /**
     * Sedes y grupos para los filtros de alumnos y pagos. Los grupos se
     * acotan a la sede elegida y solo se muestran los que tienen inscripciones.
     *
     * @return array{branches: Collection<int, Branch>, groups: Collection<int, Group>}
     */
    public function forListings(int|string|null $branchId = null): array
    {
        return [
            'branches' => $this->branches(),
            'groups' => $this->groups($branchId, onlyWithRegistrations: true, onlyActive: false),
        ];
    }

    /**
     * Sedes y grupos para el pase de lista: incluye los grupos activos aunque
     * todavía no tengan alumnos inscritos.
     *
     * @return array{branches: Collection<int, Branch>, groups: Collection<int, Group>}
     */
    public function forAttendance(int|string|null $branchId = null): array
    {
        return [
            'branches' => $this->branches(),
            'groups' => $this->groups($branchId, onlyWithRegistrations: false, onlyActive: true),
        ];
    }

    /**
     * @return Collection<int, Branch>
     */
    private function branches(): Collection
    {
        return Branch::query()
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * @return Collection<int, Group>
     */
    private function groups(
        int|string|null $branchId,
        bool $onlyWithRegistrations,
        bool $onlyActive,
    ): Collection {
        return Group::query()
            ->when($onlyActive, fn (Builder $query) => $query->active())
            ->when($onlyWithRegistrations, fn (Builder $query) => $query->whereHas('registrations'))
            ->when($branchId, function (Builder $query, int|string $branchId): void {
                $query->where('branch_id', $branchId);
            })
            ->with(['branch:id,name', 'groupType:id,name'])
            ->orderBy('branch_id')
            ->orderBy('hour_start')
            ->get(['id', 'branch_id', 'group_type_id', 'hour_start', 'hour_end']);
    }
}

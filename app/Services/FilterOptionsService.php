<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class FilterOptionsService
{
    /**
     * @return array{branches: Collection<int, Branch>, groups: Collection<int, Group>}
     */
    public function forListings(int|string|null $branchId = null): array
    {
        return [
            'branches' => Branch::query()
                ->orderBy('name')
                ->get(['id', 'name']),

            'groups' => Group::query()
                ->when($branchId, function (Builder $query, int|string $branchId): void {
                    $query->where('branch_id', $branchId);
                })
                ->whereHas('registrations')
                ->with(['branch:id,name', 'groupType:id,name'])
                ->orderBy('branch_id')
                ->orderBy('hour_start')
                ->get(['id', 'branch_id', 'group_type_id', 'hour_start', 'hour_end']),
        ];
    }
}

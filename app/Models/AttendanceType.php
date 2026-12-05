<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo de tipos de asistencia (`P`, `F`, `J`, `R`, `H`, `S`)
 * con el delta de créditos que aplica cada marca.
 */
#[Fillable(['code', 'name', 'credit_delta'])]
class AttendanceType extends Model
{
    /**
     * La PK es el código de una letra, no un id autoincremental.
     */
    public $incrementing = false;

    protected $primaryKey = 'code';

    protected $keyType = 'string';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credit_delta' => 'integer',
        ];
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'attendance_type_code', 'code');
    }
}

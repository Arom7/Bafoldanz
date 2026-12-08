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
    public const CODE_PRESENT = 'P';

    public const CODE_ABSENCE = 'F';

    public const CODE_JUSTIFIED = 'J';

    public const CODE_MAKEUP = 'R';

    public const CODE_HOLIDAY = 'H';

    public const CODE_SUSPENDED = 'S';

    /** Códigos válidos del catálogo. */
    public const CODES = [
        self::CODE_PRESENT,
        self::CODE_ABSENCE,
        self::CODE_JUSTIFIED,
        self::CODE_MAKEUP,
        self::CODE_HOLIDAY,
        self::CODE_SUSPENDED,
    ];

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

<?php

namespace Database\Seeders;

use App\Models\AttendanceType;
use Illuminate\Database\Seeder;

/**
 * Catálogo de tipos de asistencia con su delta de créditos.
 * Corre siempre (dev y producción); es dependencia de cualquier marca.
 */
class AttendanceTypeSeeder extends Seeder
{
    /**
     * Código => [nombre, delta de créditos].
     *
     * @var array<string, array{name: string, credit_delta: int}>
     */
    public const TYPES = [
        AttendanceType::CODE_PRESENT => ['name' => 'Presente', 'credit_delta' => -1],
        AttendanceType::CODE_ABSENCE => ['name' => 'Falta injustificada', 'credit_delta' => -1],
        AttendanceType::CODE_JUSTIFIED => ['name' => 'Falta justificada', 'credit_delta' => 0],
        AttendanceType::CODE_MAKEUP => ['name' => 'Reposición', 'credit_delta' => -1],
        AttendanceType::CODE_HOLIDAY => ['name' => 'Feriado', 'credit_delta' => -1],
        AttendanceType::CODE_SUSPENDED => ['name' => 'Suspendida por academia', 'credit_delta' => 0],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $code => $data) {
            AttendanceType::updateOrCreate(['code' => $code], $data);
        }
    }
}

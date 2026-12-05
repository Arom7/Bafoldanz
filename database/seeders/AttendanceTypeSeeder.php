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
        'P' => ['name' => 'Presente', 'credit_delta' => -1],
        'F' => ['name' => 'Falta injustificada', 'credit_delta' => -1],
        'J' => ['name' => 'Falta justificada', 'credit_delta' => 0],
        'R' => ['name' => 'Reposición', 'credit_delta' => -1],
        'H' => ['name' => 'Feriado', 'credit_delta' => -1],
        'S' => ['name' => 'Suspendida por academia', 'credit_delta' => 0],
    ];

    public function run(): void
    {
        foreach (self::TYPES as $code => $data) {
            AttendanceType::updateOrCreate(['code' => $code], $data);
        }
    }
}

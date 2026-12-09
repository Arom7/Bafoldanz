<?php

namespace App\Console\Commands;

use App\Services\StudentService;
use Illuminate\Console\Command;

/**
 * Baja automática de alumnos sin marcas ni renovaciones durante 15 días.
 */
class RetireInactiveStudents extends Command
{
    /**
     * @var string
     */
    protected $signature = 'students:retire-inactive';

    /**
     * @var string
     */
    protected $description = 'Da de baja a los alumnos inactivos por 15 días y deja su saldo en 0';

    public function handle(StudentService $students): int
    {
        $retired = $students->retireInactiveStudents();

        $this->info($retired === 1
            ? 'Se dio de baja 1 alumno por inactividad.'
            : "Se dieron de baja {$retired} alumnos por inactividad.");

        return self::SUCCESS;
    }
}

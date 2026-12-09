<?php

namespace App\Console\Commands;

use App\Services\AttendanceService;
use Illuminate\Console\Command;

/**
 * Cierre diario de faltas justificadas vencidas: genera la `F` de
 * seguimiento cuando no se registró una reposición a tiempo.
 */
class CloseExpiredJustifications extends Command
{
    /**
     * @var string
     */
    protected $signature = 'attendance:close-expired';

    /**
     * @var string
     */
    protected $description = 'Cierra las faltas justificadas vencidas y genera su F de seguimiento';

    public function handle(AttendanceService $attendances): int
    {
        $closed = $attendances->closeExpiredJustifications();

        $this->info($closed === 1
            ? 'Se cerró 1 falta justificada vencida.'
            : "Se cerraron {$closed} faltas justificadas vencidas.");

        return self::SUCCESS;
    }
}

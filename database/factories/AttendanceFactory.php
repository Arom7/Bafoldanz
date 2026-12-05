<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    protected $model = Attendance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_id' => Ticket::factory(),
            'date' => now()->toDateString(),
            'record_kind' => 'session',
            'attendance_type_code' => 'P',
            'expired_at' => null,
            'makeup_status' => null,
            'makeup_attendance_id' => null,
        ];
    }
}

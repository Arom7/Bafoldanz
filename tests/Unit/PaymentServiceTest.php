<?php

namespace Tests\Unit;

use App\Exceptions\PaymentAlreadyRegisteredException;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Ticket;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private PaymentService $payments;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-18 10:00:00', 'America/La_Paz'));

        $this->payments = app(PaymentService::class);
        $this->director = User::factory()->create();
        config(['payments.received_by_id' => $this->director->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_register_uses_student_fee_and_renews_thirteen_credits_once(): void
    {
        $student = Student::factory()->promo('90.00')->create();
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 13]);

        $payment = $this->payments->register([
            'ticket_id' => $ticket->id,
            'month' => '2026-12',
            'method' => 'Pago por QR',
        ]);

        $this->assertSame($ticket->id, $payment->ticket_id);
        $this->assertSame('2026-12', $payment->month);
        $this->assertSame('2026-12-01', $payment->getRawOriginal('month'));
        $this->assertSame('90.00', $payment->amount);
        $this->assertSame('Pago por QR', $payment->method);
        $this->assertSame('2026-12-18', $payment->paid_at->toDateString());
        $this->assertSame($this->director->id, $payment->received_by);
        $this->assertNull($payment->voided_at);
        $this->assertSame(26, $ticket->fresh()->credits_balance);
    }

    public function test_register_rejects_a_second_active_payment_for_the_same_month(): void
    {
        $ticket = Ticket::factory()->create();
        Payment::factory()->for($ticket)->create(['month' => '2026-12']);

        $this->expectException(PaymentAlreadyRegisteredException::class);

        $this->payments->register([
            'ticket_id' => $ticket->id,
            'month' => '2026-12',
            'method' => 'Efectivo',
        ]);
    }
}

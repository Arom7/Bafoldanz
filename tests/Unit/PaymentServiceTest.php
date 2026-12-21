<?php

namespace Tests\Unit;

use App\Exceptions\PaymentAlreadyRegisteredException;
use App\Exceptions\PaymentAlreadyVoidedException;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Group;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Ticket;
use App\Models\User;
use App\Services\FilterOptionsService;
use App\Services\PaymentService;
use Database\Seeders\AttendanceTypeSeeder;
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

    public function test_resolve_month_defaults_to_the_current_month_in_la_paz(): void
    {
        $this->assertSame('2026-12', $this->payments->resolveMonth());
        $this->assertSame('2026-12', $this->payments->resolveMonth(null));
        $this->assertSame('2026-12', $this->payments->resolveMonth(''));
    }

    public function test_resolve_month_uses_la_paz_at_the_utc_year_boundary(): void
    {
        // 2027-01-01 02:00 UTC todavía es 2026-12-31 22:00 en La Paz.
        Carbon::setTestNow(Carbon::parse('2027-01-01 02:00:00', 'UTC'));

        $this->assertSame('2026-12', $this->payments->resolveMonth());
    }

    public function test_resolve_month_keeps_an_explicit_month(): void
    {
        $this->assertSame('2026-11', $this->payments->resolveMonth('2026-11'));
        $this->assertSame('2025-03', $this->payments->resolveMonth('2025-03'));
    }

    public function test_paginate_lists_paid_and_pending_students_for_the_month(): void
    {
        $paid = $this->studentWithTicket(['name' => 'Ana']);
        Payment::factory()->for($paid->ticket)->create(['month' => '2026-12']);

        $pending = $this->studentWithTicket(['name' => 'Beto']);

        $result = $this->payments->paginate(['month' => '2026-12']);

        $this->assertSame(2, $result->total());
        $this->assertSame(['Ana', 'Beto'], $result->getCollection()->pluck('name')->all());
        $this->assertSame('paid', $result->getCollection()[0]->payment_status);
        $this->assertSame('pending', $result->getCollection()[1]->payment_status);
    }

    public function test_paginate_respects_the_collection_window_and_visits_paid_retired_students(): void
    {
        $paidRetired = $this->studentWithTicket([
            'name' => 'Ana',
            'active' => false,
            'enrolled_at' => '2026-01-10',
            'retired_at' => '2026-12-10',
        ]);
        Payment::factory()->for($paidRetired->ticket)->create(['month' => '2026-12']);

        $this->studentWithTicket([
            'name' => 'Beto',
            'enrolled_at' => '2026-12-31',
        ]);
        $this->studentWithTicket([
            'name' => 'Carla',
            'enrolled_at' => '2027-01-01',
        ]);
        $this->studentWithTicket([
            'name' => 'Dora',
            'active' => false,
            'enrolled_at' => '2026-01-10',
            'retired_at' => '2026-12-01',
        ]);

        $result = $this->payments->paginate(['month' => '2026-12']);

        $this->assertSame(['Ana', 'Beto'], $result->getCollection()->pluck('name')->all());
        $this->assertSame('paid', $result->getCollection()[0]->payment_status);
        $this->assertSame('pending', $result->getCollection()[1]->payment_status);
    }

    public function test_paginate_excludes_students_without_a_ticket(): void
    {
        Student::factory()->create(['name' => 'Sin Ticket']);

        $result = $this->payments->paginate(['month' => '2026-12']);

        $this->assertSame(0, $result->total());
    }

    public function test_paginate_filters_by_status(): void
    {
        $paid = $this->studentWithTicket(['name' => 'Ana']);
        Payment::factory()->for($paid->ticket)->create(['month' => '2026-12']);
        $this->studentWithTicket(['name' => 'Beto']);

        $paidOnly = $this->payments->paginate(['month' => '2026-12', 'status' => 'paid']);
        $pendingOnly = $this->payments->paginate(['month' => '2026-12', 'status' => 'pending']);

        $this->assertSame(['Ana'], $paidOnly->getCollection()->pluck('name')->all());
        $this->assertSame(['Beto'], $pendingOnly->getCollection()->pluck('name')->all());
    }

    public function test_paginate_treats_a_voided_payment_or_another_month_as_pending(): void
    {
        $voided = $this->studentWithTicket(['name' => 'Ana']);
        Payment::factory()->for($voided->ticket)->voided()->create(['month' => '2026-12']);

        $otherMonth = $this->studentWithTicket(['name' => 'Beto']);
        Payment::factory()->for($otherMonth->ticket)->create(['month' => '2026-11']);

        $result = $this->payments->paginate(['month' => '2026-12']);

        $this->assertSame(['Ana', 'Beto'], $result->getCollection()->pluck('name')->all());
        $this->assertSame(['pending', 'pending'], $result->getCollection()->pluck('payment_status')->all());
    }

    public function test_paginate_filters_by_search_branch_and_group(): void
    {
        $branchA = Branch::factory()->create(['name' => 'Centro']);
        $branchB = Branch::factory()->create(['name' => 'Norte']);
        $groupA = Group::factory()->for($branchA)->create();
        $groupA2 = Group::factory()->for($branchA)->create();
        $groupB = Group::factory()->for($branchB)->create();

        $this->studentWithTicket(['name' => 'Ana Uno'], branch: $branchA, group: $groupA);
        $this->studentWithTicket(['name' => 'Ana Dos'], branch: $branchB, group: $groupB);
        $this->studentWithTicket(['name' => 'Beatriz'], branch: $branchA, group: $groupA2);

        $search = $this->payments->paginate(['month' => '2026-12', 'search' => 'Ana']);
        $branch = $this->payments->paginate(['month' => '2026-12', 'branch_id' => $branchB->id]);
        $group = $this->payments->paginate(['month' => '2026-12', 'group_id' => $groupA->id]);

        $this->assertSame(['Ana Dos', 'Ana Uno'], $search->getCollection()->pluck('name')->all());
        $this->assertSame(['Ana Dos'], $branch->getCollection()->pluck('name')->all());
        $this->assertSame(['Ana Uno'], $group->getCollection()->pluck('name')->all());
    }

    public function test_paginate_uses_ten_items_per_page_and_honors_the_page_filter(): void
    {
        foreach (range(1, 12) as $index) {
            $this->studentWithTicket(['name' => sprintf('Alumno %02d', $index)]);
        }

        $secondPage = $this->payments->paginate(['month' => '2026-12', 'page' => 2]);

        $this->assertSame(10, $secondPage->perPage());
        $this->assertSame(12, $secondPage->total());
        $this->assertSame(2, $secondPage->currentPage());
        $this->assertSame(['Alumno 11', 'Alumno 12'], $secondPage->getCollection()->pluck('name')->all());
    }

    public function test_filter_options_returns_branches_and_groups_filtered_by_branch(): void
    {
        $branchA = Branch::factory()->create(['name' => 'Centro']);
        $branchB = Branch::factory()->create(['name' => 'Norte']);
        $groupA = Group::factory()->for($branchA)->create();
        $groupB = Group::factory()->for($branchB)->create();

        $this->studentWithTicket([], $branchA, $groupA);
        $this->studentWithTicket([], $branchB, $groupB);
        Group::factory()->for($branchA)->create();

        $all = app(FilterOptionsService::class)->forListings();
        $north = app(FilterOptionsService::class)->forListings($branchB->id);

        $this->assertSame(['Centro', 'Norte'], $all['branches']->pluck('name')->all());
        $this->assertSame([$groupA->id, $groupB->id], $all['groups']->pluck('id')->sort()->values()->all());
        $this->assertSame([$groupB->id], $north['groups']->pluck('id')->all());
    }

    public function test_paginate_includes_last_paid_month_ignoring_voided_payments(): void
    {
        $december = $this->studentWithTicket(['name' => 'Ana']);
        Payment::factory()->for($december->ticket)->create(['month' => '2026-11']);
        Payment::factory()->for($december->ticket)->create(['month' => '2026-12']);

        $november = $this->studentWithTicket(['name' => 'Beto']);
        Payment::factory()->for($november->ticket)->create(['month' => '2026-11']);
        Payment::factory()->for($november->ticket)->voided()->create(['month' => '2026-12']);

        $this->studentWithTicket(['name' => 'Carla']);

        $students = $this->payments
            ->paginate(['month' => '2026-12'])
            ->getCollection()
            ->keyBy('name');

        $this->assertSame('2026-12', $students['Ana']->last_paid_month);
        $this->assertSame('2026-11', $students['Beto']->last_paid_month);
        $this->assertNull($students['Carla']->last_paid_month);
    }

    public function test_month_summary_counts_only_active_payments_and_pending_students(): void
    {
        $ana = $this->studentWithTicket(['name' => 'Ana']);
        Payment::factory()->for($ana->ticket)->create(['month' => '2026-12', 'amount' => '120.00']);
        Payment::factory()->for($ana->ticket)->voided()->create(['month' => '2026-12', 'amount' => '500.00']);
        Payment::factory()->for($ana->ticket)->create(['month' => '2026-11', 'amount' => '100.00']);

        $beto = $this->studentWithTicket(['name' => 'Beto']);
        Payment::factory()->for($beto->ticket)->create(['month' => '2026-12', 'amount' => '90.00']);

        $this->studentWithTicket(['name' => 'Dora']);
        Student::factory()->retired()->create(['name' => 'Retirada']);

        $summary = $this->payments->monthSummary('2026-12');

        $this->assertSame([
            'paid' => 2,
            'pending' => 1,
            'collected' => '210.00',
        ], $summary);
    }

    public function test_month_summary_returns_zeroes_when_the_month_has_no_activity(): void
    {
        $summary = $this->payments->monthSummary('2025-01');

        $this->assertSame([
            'paid' => 0,
            'pending' => 0,
            'collected' => '0.00',
        ], $summary);
    }

    public function test_recent_payments_returns_the_latest_active_payments_with_relations(): void
    {
        $director = User::factory()->create(['name' => 'Directora Uno']);
        $ana = $this->studentWithTicket(['name' => 'Ana']);
        $beto = $this->studentWithTicket(['name' => 'Beto']);

        $older = Payment::factory()->for($ana->ticket)->create([
            'paid_at' => '2026-12-10',
            'received_by' => $director->id,
        ]);
        $newer = Payment::factory()->for($beto->ticket)->create([
            'paid_at' => '2026-12-18',
            'received_by' => $director->id,
        ]);
        $sameDay = Payment::factory()->for($ana->ticket)->create([
            'paid_at' => '2026-12-18',
            'received_by' => $director->id,
        ]);
        Payment::factory()->for($beto->ticket)->voided()->create([
            'paid_at' => '2026-12-19',
            'received_by' => $director->id,
        ]);

        $recent = $this->payments->recentPayments(2);

        $this->assertSame([$sameDay->id, $newer->id], $recent->pluck('id')->all());
        $this->assertTrue($recent->first()->relationLoaded('ticket'));
        $this->assertTrue($recent->first()->ticket->relationLoaded('student'));
        $this->assertTrue($recent->first()->relationLoaded('receivedBy'));
        $this->assertSame('Ana', $recent->first()->ticket->student->name);
        $this->assertSame('Directora Uno', $recent->first()->receivedBy->name);
        $this->assertNotContains($older->id, $recent->pluck('id')->all());
    }

    public function test_recent_payments_defaults_to_thirty_items(): void
    {
        $student = $this->studentWithTicket(['name' => 'Ana']);

        Payment::factory()->count(31)->for($student->ticket)->create([
            'received_by' => $this->director->id,
        ]);

        $this->assertCount(30, $this->payments->recentPayments());
    }

    public function test_void_marks_payment_audits_zeroes_ticket_cancels_pending_justification_and_retires_student(): void
    {
        $this->seed(AttendanceTypeSeeder::class);

        $student = Student::factory()->create([
            'fee' => '120.00',
            'is_promo' => true,
            'enrolled_at' => '2026-01-15',
        ]);
        $ticket = Ticket::factory()->for($student)->create(['credits_balance' => 26]);
        $payment = Payment::factory()->for($ticket)->create([
            'month' => '2026-12',
            'received_by' => $this->director->id,
        ]);
        $justification = Attendance::factory()->for($ticket)->create([
            'date' => '2026-12-05',
            'attendance_type_code' => 'J',
            'makeup_status' => 'pending',
            'expired_at' => '2026-12-20',
        ]);

        $voided = $this->payments->void($payment, '  Cobro duplicado  ');

        $this->assertSame($payment->id, $voided->id);
        $this->assertSame('2026-12-18 10:00:00', $voided->voided_at->format('Y-m-d H:i:s'));
        $this->assertSame($this->director->id, $voided->voided_by);
        $this->assertSame('Cobro duplicado', $voided->void_reason);
        $this->assertSame(0, $ticket->fresh()->credits_balance);
        $this->assertSame('cancelled', $justification->fresh()->makeup_status);
        $this->assertSame(0, Attendance::query()->where('record_kind', 'followup')->count());

        $student->refresh();
        $this->assertFalse($student->active);
        $this->assertFalse($student->is_promo);
        $this->assertSame('2026-12-18', $student->retired_at->toDateString());
    }

    public function test_void_without_reason_stores_null_reason(): void
    {
        $student = $this->studentWithTicket(['enrolled_at' => '2026-01-15']);
        $payment = Payment::factory()->for($student->ticket)->create([
            'month' => '2026-12',
            'received_by' => $this->director->id,
        ]);

        $this->payments->void($payment, '   ');

        $this->assertNull($payment->fresh()->void_reason);
        $this->assertFalse($student->fresh()->active);
    }

    public function test_void_rejects_an_already_voided_payment_without_changing_effects(): void
    {
        $student = $this->studentWithTicket(['is_promo' => true]);
        $ticket = $student->ticket;
        $payment = Payment::factory()->for($ticket)->create([
            'month' => '2026-12',
            'voided_at' => '2026-12-17 09:00:00',
            'voided_by' => $this->director->id,
            'void_reason' => 'Original',
        ]);

        try {
            $this->payments->void($payment, 'Otro motivo');
            $this->fail('Se esperaba PaymentAlreadyVoidedException.');
        } catch (PaymentAlreadyVoidedException) {
            // La anulación es de un solo uso.
        }

        $payment->refresh();
        $this->assertSame('2026-12-17 09:00:00', $payment->voided_at->format('Y-m-d H:i:s'));
        $this->assertSame('Original', $payment->void_reason);
        $this->assertTrue($student->fresh()->active);
        $this->assertTrue($student->fresh()->is_promo);
        $this->assertSame(13, $ticket->fresh()->credits_balance);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function studentWithTicket(array $attributes = [], ?Branch $branch = null, ?Group $group = null): Student
    {
        $factory = Student::factory();

        if ($group !== null) {
            $factory = $factory->forGroup($group);
        } elseif ($branch !== null) {
            $factory = $factory->forBranch($branch);
        }

        $student = $factory->create($attributes);
        Ticket::factory()->for($student)->create();

        return $student;
    }
}

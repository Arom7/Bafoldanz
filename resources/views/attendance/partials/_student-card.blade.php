@php
    $ticket = $student->ticket;
    $marks = $ticket?->attendances ?? collect();
    $mark = $marks->firstWhere('record_kind', 'session');
    $pending = (int) ($student->pending_justifications_count ?? 0);
    $balance = $ticket?->credits_balance ?? 0;
    $available = max(0, $balance - $pending);
    $group = $student->registration?->group;

    $attended = in_array($mark?->attendance_type_code, ['P', 'R'], true);
    $state = match (true) {
        $attended => 'attended',
        $available <= 0 => 'empty',
        $available <= 2 => 'low',
        default => 'ok',
    };

    $markClasses = match ($mark?->attendance_type_code) {
        'P', 'R' => 'pill-ok',
        'F' => 'pill-danger',
        default => 'rounded-full border border-border bg-surface px-2 py-0.5 text-[11px] font-bold text-muted',
    };

    $markIcon = match ($mark?->attendance_type_code) {
        'P' => 'check_circle',
        'R' => 'sync',
        'F' => 'block',
        'J' => 'edit_calendar',
        'H' => 'celebration',
        'S' => 'pause_circle',
        default => 'info',
    };

    $initials = \Illuminate\Support\Str::upper(
        str($student->name)
            ->squish()
            ->explode(' ')
            ->take(2)
            ->map(fn (string $word): string => mb_substr($word, 0, 1))
            ->implode('')
    );

    $date = $filters['date'] ?? now()->toDateString();
    $filterContext = array_filter([
        'branch_id' => $filters['branch_id'] ?? null,
        'group_id' => $filters['group_id'] ?? null,
        'search' => $filters['search'] ?? null,
        'page' => $filters['page'] ?? null,
    ], fn (int|string|null $value): bool => $value !== null && $value !== '');
@endphp

<article data-state="{{ $state }}"
    class="group flex items-center justify-between gap-3 rounded-2xl border border-border bg-surface-alt p-3.5 data-[state=attended]:border-tertiary/40 data-[state=attended]:bg-tertiary/10 data-[state=empty]:border-danger/50 data-[state=empty]:bg-danger/10 data-[state=low]:border-warning/40 data-[state=low]:bg-warning/10">
    <div class="flex min-w-0 items-center gap-3">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-border bg-surface font-sans text-sm font-bold tracking-wide text-muted group-data-[state=attended]:border-tertiary/40 group-data-[state=attended]:bg-tertiary/10 group-data-[state=attended]:text-tertiary group-data-[state=empty]:border-danger/50 group-data-[state=empty]:bg-danger/10 group-data-[state=empty]:text-danger group-data-[state=low]:border-warning/40 group-data-[state=low]:bg-warning/10 group-data-[state=low]:text-warning">
            {{ $initials !== '' ? $initials : '—' }}
        </div>

        <div class="flex min-w-0 flex-col gap-1.5">
            <div class="flex items-center gap-2">
                <p class="truncate font-sans text-sm font-semibold text-white">{{ $student->name }}</p>
                <span class="h-2 w-2 shrink-0 rounded-full bg-tertiary/70 group-data-[state=attended]:bg-tertiary group-data-[state=empty]:bg-danger group-data-[state=low]:bg-warning group-data-[state=low]:animate-pulse"
                    aria-hidden="true"></span>
            </div>

            <p class="truncate text-[11px] text-muted">
                @if ($group)
                    {{ $group->groupType?->name }} · {{ $group->branch?->name }} · {{ $group->hour_start }}–{{ $group->hour_end }}
                @else
                    Sin grupo asignado
                @endif
            </p>

            <div class="flex flex-wrap items-center gap-1.5">
                @if ($mark)
                    <span class="{{ $markClasses }} inline-flex items-center gap-1">
                        <span class="material-symbols-outlined text-[13px]" aria-hidden="true">{{ $markIcon }}</span>
                        {{ $mark->attendanceType?->name ?? $mark->attendance_type_code }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full border border-dashed border-border bg-surface px-2 py-0.5 text-[11px] font-bold text-muted">
                        Sin marca
                    </span>
                @endif

                <a href="{{ route('tickets.show', [$ticket, ...$filterContext, 'date' => $date]) }}"
                    class="relative inline-flex items-center gap-1 rounded-full border border-border bg-surface px-2 py-0.5 text-[11px] font-bold text-white transition-colors before:absolute before:-inset-x-0.5 before:-inset-y-2.5 before:content-[''] hover:border-primary/60 hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/60"
                    aria-label="Ver ticket de {{ $student->name }}">
                    <span class="material-symbols-outlined text-[13px] text-secondary" aria-hidden="true">confirmation_number</span>
                    {{ $balance }} {{ $balance === 1 ? 'clase' : 'clases' }}
                </a>

                <span class="inline-flex items-center gap-1 rounded-full border border-border bg-surface px-2 py-0.5 text-[11px] text-muted">
                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">event_available</span>
                    {{ $available }} {{ $available === 1 ? 'disponible' : 'disponibles' }}
                </span>
            </div>

            @if ($pending > 0)
                <p class="inline-flex items-center gap-1.5 text-[11px] text-secondary">
                    <span class="material-symbols-outlined text-[13px]" aria-hidden="true">pending_actions</span>
                    {{ $pending }} {{ $pending === 1 ? 'justificación pendiente' : 'justificaciones pendientes' }}
                </p>
            @endif
        </div>
    </div>

    <div class="shrink-0">
        @if ($mark && $mark->attendance_type_code === 'R')
            <span title="La reposición se gestiona desde su justificación."
                class="inline-flex shrink-0 items-center gap-1 rounded-xl border border-border bg-surface px-3 py-2 text-[11px] font-bold text-muted">
                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">sync</span>
                Reposición
            </span>
        @elseif ($mark)
            <button type="button" data-correct-attendance data-current-code="{{ $mark->attendance_type_code }}"
                data-student-name="{{ $student->name }}"
                class="inline-flex shrink-0 items-center gap-1 rounded-xl border border-border bg-surface px-3 py-2 text-[12px] font-semibold text-white transition-colors hover:border-primary/60 hover:text-primary">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
                Corregir
            </button>
            <form method="POST" action="{{ route('attendance.correct', $mark) }}" data-correct-form hidden>
                @csrf
                @method('PATCH')
                <input type="hidden" name="attendance_type_code" data-correct-type value="">
                @foreach ($filterContext as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
            </form>
        @elseif ($state === 'empty')
            <span
                class="inline-flex items-center gap-1 rounded-xl border border-danger/40 bg-danger/10 px-3 py-2 text-[11px] font-bold text-danger">
                <span class="material-symbols-outlined text-[15px]" aria-hidden="true">block</span>
                Sin clases
            </span>
        @else
            <form method="POST" action="{{ route('attendance.store') }}">
                @csrf
                <input type="hidden" name="ticket_id" value="{{ $ticket->id }}">
                <input type="hidden" name="date" value="{{ $date }}">
                <input type="hidden" name="attendance_type_code" value="P">
                @foreach ($filterContext as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <button type="submit"
                    class="inline-flex shrink-0 items-center gap-1 rounded-xl bg-tertiary px-3 py-2 text-[12px] font-bold text-bg transition-opacity hover:opacity-90 group-data-[state=low]:bg-warning">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">done</span>
                    Asistencia
                </button>
            </form>
        @endif
    </div>
</article>

@extends('layouts.app')
@section('title', 'DTR Summary · Scholar DTR')

@php
    use App\Support\DtrSummary;
    use Illuminate\Support\Carbon;

    $s = $summary;
    // The scholar whose records are shown. Heads/the coordinator see someone else's, read-only.
    $user = $scholar ?? auth()->user();
    $readOnly = $readOnly ?? false;
    $link = fn (string $m) => $readOnly ? route('team.scholar', ['scholar' => $user->id, 'month' => $m]) : route('dashboard', ['month' => $m]);
    $firstName = explode(' ', trim($user->name))[0];
    $clock = fn (?string $t) => $t ? Carbon::createFromFormat('H:i', substr($t, 0, 5))->format('g:i a') : '—';
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

    $isAll = $month === 'all';
    $current = $isAll ? now()->startOfMonth() : Carbon::createFromFormat('Y-m-d', $month.'-01');
    $label = $isAll ? 'All records' : $current->format('F Y');
    $prev = $current->copy()->subMonth()->format('Y-m');
    $next = $current->copy()->addMonth()->format('Y-m');

    // Absences from lates (every N minutes late = 1 absent) count against attendance too.
    $attendance = $s['total_days'] ? round(max(0, $s['total_days'] - $s['total_absent']) / $s['total_days'] * 100) : null;
    $per = DtrSummary::lateMinutesPerAbsence();
    $plural = fn (int $n, string $word) => $n.' '.$word.($n == 1 ? '' : 's');
    $absentSub = $s['late_absences']
        ? $plural($s['absent'], 'day').' + '.$s['late_absences'].' from lates'
        : ($s['absent'] == 1 ? 'day' : 'days');
    $withHours = fn (int $min) => $min >= 60 ? ' ('.DtrSummary::hm($min).')' : '';
    $lateSub = $s['late_minutes'].' min total'.$withHours($s['late_minutes']);
    if ($per && $s['late_absences']) {
        $lateSub .= ' = '.$plural($s['late_absences'], 'absence');
    }
    if ($per && $s['late_toward_next'] !== null && $s['late_minutes']) {
        $lateSub .= ' · '.($per - $s['late_toward_next']).' min more = '.($s['late_absences'] ? 'another absence' : '1 absent');
    }

    $cards = [
        ['Days present', $s['present'], 'of '.$s['total_days'].' duty days'.($s['holiday'] ? ' · '.$s['holiday'].' holiday' : ''), 'bi-person-check', '#FFF6DA', '#9E6C00'],
        ['Regular schedule', $s['regular'], $s['regular_on_time'].' on time', 'bi-calendar-check', '#E7F6EC', '#1E7B45'],
        ['Swapped', $s['swap'], $s['swap'] == 1 ? 'day' : 'days', 'bi-arrow-left-right', '#EFEAFB', '#5A3FB0'],
        ['Change of schedule', $s['change_sched'], $s['change_sched'] == 1 ? 'day' : 'days', 'bi-shuffle', '#E3F1FA', '#0B6A92'],
        ['Absent', $s['total_absent'], $absentSub, 'bi-x-circle', '#FDE8EA', '#B42335'],
        ['Late', $s['late_days'].' '.($s['late_days'] == 1 ? 'day' : 'days'), $lateSub, 'bi-alarm', '#FFEDD5', '#C2410C'],
        ['Undertime', $s['undertime_minutes'].' min', ($s['undertime_minutes'] >= 60 ? DtrSummary::hm($s['undertime_minutes']) : 'left early').($s['missed_duty_times'] ? ' · incl. '.$plural($s['missed_duty_times'], 'missed duty time') : ''), 'bi-hourglass-split', '#FFF1E0', '#A35200'],
        ['Hours rendered', DtrSummary::hm($s['minutes_rendered']), 'time in → time out', 'bi-stopwatch', '#EEF0F3', '#2B2F36'],
    ];
@endphp

@section('content')
@if ($readOnly && $user->archived_at)
    <div class="alert alert-secondary d-flex align-items-center gap-2 no-print">
        <i class="bi bi-archive"></i>
        <div>This scholar is <strong>archived</strong> since {{ $user->archived_at->format('M j, Y') }} and can't sign in. <a href="#manage">Restore or delete</a></div>
    </div>
@endif
@if (! $readOnly && $user->section && ! $user->section_confirmed_at)
    <div class="alert alert-warning d-flex align-items-center gap-2 no-print">
        <i class="bi bi-hourglass-split"></i>
        <div>Waiting for the Head Librarian of <strong>{{ $user->section->name }}</strong> to confirm you. You can keep adding your DTR meanwhile.
            Wrong section? <a href="{{ route('profile') }}">Change it in Profile</a>.</div>
    </div>
@endif
{{-- Welcome strip --}}
<div class="welcome-strip mb-4">
    <div class="row g-3 align-items-center">
        <div class="col-lg-4 d-flex align-items-center gap-3">
            <span class="icon-tile sm"><i class="bi bi-person-fill"></i></span>
            <div>
                @if ($readOnly)
                    <div class="eyebrow">Scholar</div>
                    <div class="big">{{ $user->name }}</div>
                    <div class="muted">{{ $user->section?->name }}@if ($user->student_no) · {{ $user->student_no }}@endif</div>
                @else
                    <div class="eyebrow">Welcome back</div>
                    <div class="big">{{ $greeting }}, <span class="gold text-uppercase">{{ $firstName }}</span>!</div>
                @endif
            </div>
        </div>
        <div class="col-sm-6 col-lg-4 d-flex align-items-center gap-3 divide-lg">
            <span class="icon-tile sm"><i class="bi bi-calendar3"></i></span>
            <div>
                <div class="eyebrow">Today</div>
                <div class="big">{{ now()->format('D, M j, Y') }}</div>
                <div class="muted"><span id="clock">{{ now()->format('g:i A') }}</span> · Philippine Standard Time</div>
            </div>
        </div>
        <div class="col-sm-6 col-lg-4 d-flex align-items-center gap-3 divide-lg">
            <span class="icon-tile sm dark"><i class="bi bi-graph-up-arrow"></i></span>
            <div class="flex-grow-1">
                <div class="eyebrow">{{ $label }}</div>
                @if ($attendance !== null)
                    <div class="big">{{ $attendance }}% attendance</div>
                    <div class="progress mt-1" style="height:5px;background:#3A3F47" role="progressbar" aria-label="Attendance" aria-valuenow="{{ $attendance }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-ust" style="width: {{ $attendance }}%"></div>
                    </div>
                    <div class="muted mt-1">
                        @if ($s['total_absent'] === 0 && $s['late_days'] === 0) Perfect record: no absences, no lates
                        @else {{ $plural($s['late_days'], 'late day') }} · {{ $s['total_absent'] }} absent @if ($s['late_absences']) ({{ $s['late_absences'] }} from lates) @endif @endif
                    </div>
                @else
                    <div class="big">No records yet</div>
                    <div class="muted">Add your DTR to see your attendance</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Title + month controls --}}
<x-page-header icon="bi-bar-chart-fill" title="DTR Summary" :subtitle="($readOnly ? $user->name.'\'s attendance for ' : 'Your attendance for ').$label">
    <x-slot:actions>
        @if ($readOnly)
            <a href="{{ route('team.index', ['month' => $isAll ? null : $month]) }}" class="btn btn-white border"><i class="bi bi-arrow-left me-1"></i> All scholars</a>
            @if (auth()->user()->isCoordinator())
                <a href="#manage" class="btn btn-white border"><i class="bi bi-gear me-1"></i> Manage</a>
            @endif
        @endif
        <div class="btn-group" role="group" aria-label="Choose month">
            <a href="{{ $link($prev) }}" class="btn btn-white border" title="Previous month"><i class="bi bi-chevron-left"></i></a>
            <form method="GET" action="{{ $readOnly ? route('team.scholar', $user) : route('dashboard') }}" class="d-flex">
                <input type="month" name="month" value="{{ $current->format('Y-m') }}" onchange="this.form.submit()"
                       class="form-control rounded-0 border-start-0 border-end-0" style="width: 11rem" aria-label="Month">
            </form>
            <a href="{{ $link($next) }}" class="btn btn-white border" title="Next month"><i class="bi bi-chevron-right"></i></a>
        </div>
        <a href="{{ $link('all') }}" class="btn {{ $isAll ? 'btn-dark' : 'btn-white border' }}">All time</a>
        <button onclick="window.print()" class="btn btn-white border" title="Print summary"><i class="bi bi-printer"></i></button>
        @unless ($readOnly)
            <a href="{{ route('entries.create') }}" class="btn btn-ust"><i class="bi bi-plus-lg me-1"></i> Add DTR</a>
        @endunless
    </x-slot:actions>
</x-page-header>

{{-- Stat cards --}}
<div class="row g-3 mb-4">
    @foreach ($cards as [$title, $value, $sub, $icon, $bg, $fg])
        <div class="col-6 col-xl-3">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="stat-label">{{ $title }}</span>
                        <span class="stat-icon" style="background: {{ $bg }}; color: {{ $fg }}"><i class="bi {{ $icon }}"></i></span>
                    </div>
                    <div class="stat-value" style="color: {{ $fg }}">{{ $value }}</div>
                    <div class="small text-muted mt-1">{{ $sub }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Daily record --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center py-3">
        <div class="section-head">
            <span class="icon-tile sm"><i class="bi bi-list-check"></i></span>
            <div>
                <div class="fw-semibold">Daily record</div>
                <div class="small text-muted fw-normal">{{ $readOnly ? 'Every duty day saved' : "Every duty day you've saved" }} for {{ $label }}</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            @php $dayCount = $entries->pluck('date')->unique()->count(); @endphp
            <span class="badge rounded-pill bg-ust-soft text-dark">{{ $dayCount }} {{ $dayCount == 1 ? 'day' : 'days' }}</span>
            @if ($month !== 'all' && $entries->isNotEmpty())
                <div class="btn-group btn-group-sm no-print" role="group" aria-label="Choose view">
                    <button type="button" class="btn btn-white border view-btn active" data-view-btn="list"><i class="bi bi-list-ul"></i><span class="d-none d-sm-inline ms-1">List</span></button>
                    <button type="button" class="btn btn-white border view-btn" data-view-btn="calendar"><i class="bi bi-calendar3"></i><span class="d-none d-sm-inline ms-1">Calendar</span></button>
                </div>
            @endif
        </div>
    </div>
    @if ($entries->isEmpty())
        <div class="card-body text-center py-5 empty-state">
            <i class="bi bi-journal-plus d-block mb-2"></i>
            <h2 class="h5">No DTR yet for {{ $label }}</h2>
            @if ($readOnly)
                <p class="text-muted mb-0">This scholar hasn't saved any days for this month yet.</p>
            @else
                <p class="text-muted">Type your days or upload a photo of your DTR sheet, and your summary will appear here.</p>
                <a href="{{ route('entries.create') }}" class="btn btn-ust"><i class="bi bi-plus-lg me-1"></i> Add your DTR</a>
            @endif
        </div>
    @else
        @if ($month !== 'all')
            @php
                // Month grid, weeks starting on Sunday. Each cell: the saved entry, or whether it was a duty day.
                $first = \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
                $byDate = $entries->groupBy(fn ($x) => substr((string) $x->date, 0, 10));
                $week = $user->scheduleMap();
                $todayStr = now()->toDateString();
                $ampm = fn (?string $t) => $t ? \Illuminate\Support\Carbon::createFromFormat('H:i', substr($t, 0, 5))->format('g:i a') : null;
                $cells = array_fill(0, $first->dayOfWeek, null); // blanks before the 1st
                for ($d = $first->copy(); $d->month === $first->month; $d->addDay()) {
                    $cells[] = $d->copy();
                }
                while (count($cells) % 7) { $cells[] = null; }
            @endphp
            <div data-view="calendar" class="d-none p-2 p-md-3">
                <div class="cal">
                    @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dn)
                        <div class="cal-head">{{ $dn }}</div>
                    @endforeach
                    @foreach ($cells as $day)
                        @if (! $day)
                            <div class="cal-cell cal-blank"></div>
                            @continue
                        @endif
                        @php
                            $ds = $day->toDateString();
                            // A day can have several duty times (e.g. 8–10am and 4–6pm): one entry each.
                            $group = $byDate->get($ds, collect());
                            $e = $group->first();
                            $duty = $group->where('status', '!=', 'holiday');
                            $attended = $duty->whereNotIn('status', \App\Models\DtrEntry::NO_TIME_STATUSES);
                            $dayStatus = ! $e ? null : ($duty->isEmpty() ? 'holiday' : ($attended->isEmpty() ? 'absent' : $attended->first()->status));
                            $dayEntry = $group->firstWhere('status', $dayStatus) ?? $e;
                            $dayLate = (int) $attended->sum('late_minutes');
                            $isDuty = isset($week[$day->dayOfWeekIso]);
                            $missing = ! $e && $isDuty && $ds < $todayStr;
                            $notSaved = $e && $isDuty && $ds < $todayStr && ! $group->contains(fn ($x) => in_array($x->status, \App\Models\DtrEntry::NO_TIME_STATUSES, true))
                                ? max(0, count($week[$day->dayOfWeekIso]) - $group->count()) : 0;
                        @endphp
                        <div class="cal-cell {{ $dayStatus ? 'cal-'.$dayStatus : '' }} {{ $dayLate ? 'cal-late' : '' }} {{ $ds === $todayStr ? 'cal-today' : '' }} {{ $missing ? 'cal-missing' : '' }} {{ ! $e && ! $isDuty ? 'cal-off' : '' }}">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="cal-day">{{ $day->day }}</span>
                                @if ($e && ! $readOnly)
                                    <a href="{{ route('entries.edit', $e) }}" class="cal-edit stretched-link no-print" title="Edit {{ $day->format('M j') }}"><i class="bi bi-pencil"></i></a>
                                @endif
                            </div>
                            @if ($e)
                                <span class="badge rounded-pill badge-{{ $dayStatus }} cal-status">{{ $dayEntry->statusLabel() }}</span>
                                @foreach ($group as $x)
                                    @if (in_array($x->status, \App\Models\DtrEntry::NO_TIME_STATUSES, true))
                                        @if ($group->count() > 1 && $attended->isNotEmpty())
                                            <div class="cal-note text-danger">{{ $x->shiftLabel() }} duty: {{ strtolower($x->statusLabel()) }}</div>
                                        @endif
                                    @else
                                        <div class="cal-times {{ $loop->first ? '' : 'cal-times-more' }}">
                                            <div><span class="cal-tag in">IN</span> {{ $ampm($x->time_in) ?? '—' }}</div>
                                            <div><span class="cal-tag out">OUT</span> {{ $ampm($x->time_out) ?? '—' }}</div>
                                        </div>
                                    @endif
                                @endforeach
                                @if ($dayLate)
                                    <div class="cal-note text-late"><i class="bi bi-alarm"></i> {{ $dayLate }}<span class="d-none d-md-inline"> min</span><span class="d-md-none">m</span> late</div>
                                @endif
                                @if ($notSaved)
                                    <div class="cal-note text-muted">{{ $notSaved }} duty time not saved</div>
                                @endif
                                @if ($e->remarks && $e->remarks !== 'from scan')
                                    <div class="cal-note text-muted text-truncate" title="{{ $e->remarks }}">{{ \Illuminate\Support\Str::of($e->remarks)->replace(' (from scan)', '') }}</div>
                                @endif
                            @elseif ($missing)
                                <div class="cal-note text-muted">Duty day · no record</div>
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap gap-3 small text-muted mt-3 px-1">
                    <span><span class="cal-key" style="background:#E7F6EC"></span> On time</span>
                    <span><span class="cal-key" style="background:#FFF1DE"></span> Late</span>
                    <span><span class="cal-key" style="background:#FDE8EA"></span> Absent</span>
                    <span><span class="cal-key" style="background:#EEF0F3"></span> Holiday</span>
                    <span><span class="cal-key cal-key-missing"></span> Duty day, nothing saved</span>
                </div>
            </div>
        @endif

        <div data-view="list" class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="text-uppercase">
                    <tr>
                        <th class="ps-3">Date</th>
                        <th>Status</th>
                        <th>Schedule</th>
                        <th>Time in</th>
                        <th>Time out</th>
                        <th class="text-end">Late</th>
                        <th class="text-end">Undertime</th>
                        <th>Remarks</th>
                        @unless ($readOnly)<th class="no-print"></th>@endunless
                    </tr>
                </thead>
                <tbody>
                @php $attendedDates = $entries->whereNotIn('status', \App\Models\DtrEntry::NO_TIME_STATUSES)->pluck('date')->flip(); @endphp
                @foreach ($entries as $e)
                    @php $missedMin = $e->status === 'absent' && isset($attendedDates[$e->date]) ? max(0, (\App\Models\DtrEntry::toMinutes($e->sched_out) ?? 0) - (\App\Models\DtrEntry::toMinutes($e->sched_in) ?? 0)) : 0; @endphp
                    <tr class="{{ $e->status === 'absent' ? 'row-absent' : ($e->late_minutes > 0 ? 'row-late' : '') }}">
                        <td class="ps-3 text-nowrap fw-medium">
                            @if ($e->shift > 1 && $entries->where('date', $e->date)->count() > 1)
                                <span class="text-muted fw-normal small ps-2">↳ {{ $e->shiftLabel() }} duty</span>
                            @else
                                {{ $e->dateCarbon()->format('D, M j') }}
                                @if ($e->shift > 1) <span class="text-muted fw-normal small">· {{ $e->shiftLabel() }} duty</span> @endif
                            @endif
                        </td>
                        <td><span class="badge rounded-pill badge-{{ $e->status }}">{{ $e->statusLabel() }}</span></td>
                        <td class="text-muted text-nowrap">{{ $e->sched_in && $e->sched_out ? $clock($e->sched_in).' – '.$clock($e->sched_out) : '—' }}</td>
                        <td class="text-nowrap">{{ $clock($e->time_in) }}</td>
                        <td class="text-nowrap">{{ $clock($e->time_out) }}</td>
                        <td class="text-end text-nowrap">
                            @if ($e->late_minutes)<span class="fw-semibold text-late">{{ $e->late_minutes }} min</span>
                            @elseif (! in_array($e->status, ['absent', 'holiday']))<span class="text-success small"><i class="bi bi-check-circle"></i> On time</span>
                            @else<span class="text-muted">—</span>@endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($e->undertime_minutes || $missedMin)<span class="text-late" @if ($missedMin) title="Missed this duty time on a day you came in" @endif>{{ $e->undertime_minutes + $missedMin }} min</span>
                            @else<span class="text-muted">—</span>@endif
                        </td>
                        <td class="text-muted small">
                            {{ $e->remarks }}
                            @if ($e->dtr_upload_id)
                                <a href="{{ route('uploads.show', $e->dtr_upload_id) }}" target="_blank" class="ms-1 text-nowrap" title="View scanned DTR"><i class="bi bi-image"></i> scan</a>
                            @endif
                        </td>
                        @unless ($readOnly)
                        <td class="text-end text-nowrap pe-3 no-print">
                            <a href="{{ route('entries.edit', $e) }}" class="btn btn-sm btn-white border" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('entries.destroy', $e) }}" class="d-inline" onsubmit="return confirm('Delete {{ $e->dateCarbon()->format('M j') }} from your DTR?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-white border text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                        @endunless
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="fw-semibold">
                    <tr>
                        <td class="ps-3" colspan="5">Total</td>
                        <td class="text-end text-late">{{ $s['late_minutes'] }} min</td>
                        <td class="text-end text-late">{{ $s['undertime_minutes'] }} min</td>
                        <td colspan="{{ $readOnly ? 1 : 2 }}"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

{{-- Uploaded scans --}}
@if ($uploads->isNotEmpty())
<div class="card no-print">
    <div class="card-header py-3">
        <div class="section-head">
            <span class="icon-tile sm"><i class="bi bi-images"></i></span>
            <div>
                <div class="fw-semibold">Uploaded DTR scans</div>
                <div class="small text-muted fw-normal">{{ $readOnly ? 'Photos saved with these records' : 'Photos saved with your records' }}</div>
            </div>
        </div>
    </div>
    <ul class="list-group list-group-flush">
        @foreach ($uploads as $u)
            <li class="list-group-item d-flex align-items-center justify-content-between gap-3 py-3">
                <a href="{{ route('uploads.show', $u) }}" target="_blank" class="text-truncate"><i class="bi bi-file-earmark-image me-1"></i>{{ $u->original_name }}</a>
                <div class="d-flex align-items-center gap-2 small text-muted text-nowrap">
                    <span>{{ $u->entries_count }} {{ $u->entries_count == 1 ? 'day' : 'days' }} · {{ $u->created_at->format('M j, g:i A') }}</span>
                    @unless ($readOnly)
                    <form method="POST" action="{{ route('uploads.destroy', $u) }}" onsubmit="return confirm('Remove this scanned file? Your saved days will stay.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-link text-danger p-0" title="Remove scan"><i class="bi bi-trash"></i></button>
                    </form>
                    @endunless
                </div>
            </li>
        @endforeach
    </ul>
</div>
@endif

@if ($readOnly && auth()->user()->isCoordinator())
    @include('team._manage')
@endif
@endsection

@push('head')
<style>
    @media (min-width: 992px) { .divide-lg { border-left: 1px solid #3A3F47; padding-left: 1.5rem; } }

    /* Calendar view */
    .view-btn.active { background: var(--ust-gold); border-color: var(--ust-gold) !important; font-weight: 600; }
    .cal { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px; }
    .cal-head { text-align: center; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; padding: .25rem 0; }
    .cal-cell { min-height: 118px; border: 1px solid #E5E7EB; border-radius: .6rem; background: #fff; padding: .4rem .45rem; font-size: .75rem; position: relative; }
    .cal-blank { background: transparent; border-color: transparent; }
    .cal-off { background: #FAFAFB; }
    .cal-day { font-weight: 700; font-size: .85rem; }
    .cal-today { outline: 2px solid var(--ust-gold); outline-offset: -1px; }
    .cal-today .cal-day { background: var(--ust-gold); border-radius: 999px; padding: 0 .4rem; }
    .cal-regular, .cal-swap, .cal-change_sched { background: #F3FBF6; border-color: #CDEBD8; }
    .cal-late { background: #FFF8EE; border-color: #FBD9A8; }
    .cal-absent { background: #FEF2F3; border-color: #F6C9CE; }
    .cal-holiday { background: #F4F5F7; border-color: #DCDFE4; }
    .cal-missing { border-style: dashed; border-color: #C9CDD3; }
    .cal-times-more { border-top: 1px dashed rgba(0,0,0,.15); margin-top: .2rem; padding-top: .2rem; }
    .cal-status { font-size: .62rem; margin: .2rem 0 .3rem; max-width: 100%; overflow: hidden; text-overflow: ellipsis; display: inline-block; }
    .cal-times { line-height: 1.55; white-space: nowrap; }
    .cal-tag { display: inline-block; width: 2.1rem; text-align: center; border-radius: .3rem; font-size: .6rem; font-weight: 700; color: #fff; margin-right: .2rem; }
    .cal-tag.in { background: #1E7B45; }
    .cal-tag.out { background: #B42335; }
    .cal-note { font-size: .68rem; margin-top: .15rem; }
    .cal-edit { color: #9CA3AF; font-size: .75rem; }
    .cal-edit:hover { color: #111; }
    .cal-key { display: inline-block; width: .9rem; height: .9rem; border-radius: .25rem; border: 1px solid #DCDFE4; vertical-align: -2px; margin-right: .2rem; }
    .cal-key-missing { border: 1px dashed #9CA3AF; background: #fff; }
    /* Phones: keep the grid, show just the essentials */
    @media (max-width: 767.98px) {
        .cal { gap: 3px; }
        .cal-head { font-size: .6rem; }
        .cal-cell { min-height: 64px; padding: .25rem; font-size: .6rem; }
        .cal-status, .cal-note:not(.text-late), .cal-edit i, .cal-tag { display: none; }
        .cal-times div:last-child { color: #6c757d; }
        .cal-note.text-late { font-size: .58rem; }
    }
    @media print { [data-view].d-none { display: none !important; } }
</style>
@endpush

@push('scripts')
<script>
// Live clock in Philippine time.
(function () {
    const el = document.getElementById('clock');
    const fmt = new Intl.DateTimeFormat('en-PH', { hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Manila' });
    const tick = () => { el.textContent = fmt.format(new Date()); };
    tick(); setInterval(tick, 15000);
})();

// List / Calendar switch, remembered on this device.
(function () {
    const buttons = document.querySelectorAll('[data-view-btn]');
    if (!buttons.length) return;
    const show = (view) => {
        document.querySelectorAll('[data-view]').forEach(el => el.classList.toggle('d-none', el.dataset.view !== view));
        buttons.forEach(b => b.classList.toggle('active', b.dataset.viewBtn === view));
        try { localStorage.setItem('dtr-view', view); } catch {}
    };
    buttons.forEach(b => b.addEventListener('click', () => show(b.dataset.viewBtn)));
    let saved = 'list';
    try { saved = localStorage.getItem('dtr-view') || 'list'; } catch {}
    show(saved === 'calendar' ? 'calendar' : 'list');
})();
</script>
@endpush

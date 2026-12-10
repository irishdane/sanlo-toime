@extends('layouts.app')
@section('title', 'Summary · Scholar DTR')

@php
    use App\Support\DtrSummary;
    use Illuminate\Support\Carbon;

    $s = $summary;
    $user = auth()->user();
    $firstName = explode(' ', trim($user->name))[0];
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

    $isAll = $month === 'all';
    $current = $isAll ? now()->startOfMonth() : Carbon::createFromFormat('Y-m-d', $month.'-01');
    $label = $isAll ? 'All records' : $current->format('F Y');
    $prev = $current->copy()->subMonth()->format('Y-m');
    $next = $current->copy()->addMonth()->format('Y-m');

    $attendance = $s['total_days'] ? round($s['present'] / $s['total_days'] * 100) : 0;

    $cards = [
        ['Days present', $s['present'], 'of '.$s['total_days'].' recorded', 'bi-person-check-fill', '#FFF4D1', '#A67400'],
        ['Regular schedule', $s['regular'], $s['regular_on_time'].' on time', 'bi-calendar-check-fill', '#E3F5EA', '#157347'],
        ['Swapped', $s['swap'], $s['swap'] == 1 ? 'day' : 'days', 'bi-arrow-left-right', '#EEE8FB', '#5A3FB0'],
        ['Change of schedule', $s['change_sched'], $s['change_sched'] == 1 ? 'day' : 'days', 'bi-shuffle', '#E0F2FB', '#0B6A92'],
        ['Absent', $s['absent'], $s['absent'] == 1 ? 'day' : 'days', 'bi-x-circle-fill', '#FDE5E7', '#B02A37'],
        ['Late', $s['late_days'].' '.($s['late_days'] == 1 ? 'day' : 'days'), $s['late_minutes'].' min total ('.DtrSummary::hm($s['late_minutes']).')', 'bi-alarm-fill', '#FFE8D9', '#D9480F'],
        ['Undertime', $s['undertime_minutes'].' min', DtrSummary::hm($s['undertime_minutes']), 'bi-hourglass-split', '#FFF0E0', '#B35C00'],
        ['Hours rendered', DtrSummary::hm($s['minutes_rendered']), 'time in → time out', 'bi-stopwatch-fill', '#EDEDED', '#333'],
    ];
@endphp

@section('content')
{{-- Greeting + month picker --}}
<div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
    <div>
        <h1 class="h3 mb-1">{{ $greeting }}, {{ $firstName }}! 👋</h1>
        <p class="text-muted mb-0">
            Here's your DTR summary for <strong class="text-dark">{{ $label }}</strong>
            @if ($user->student_no)<span class="badge text-bg-light border ms-1">{{ $user->student_no }}</span>@endif
        </p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2 no-print">
        <div class="btn-group shadow-sm" role="group" aria-label="Choose month">
            <a href="{{ route('dashboard', ['month' => $prev]) }}" class="btn btn-light border" title="Previous month"><i class="bi bi-chevron-left"></i></a>
            <form method="GET" action="{{ route('dashboard') }}" class="d-flex">
                <input type="month" name="month" value="{{ $current->format('Y-m') }}" onchange="this.form.submit()"
                       class="form-control rounded-0 border-start-0 border-end-0" style="width: 11rem" aria-label="Month">
            </form>
            <a href="{{ route('dashboard', ['month' => $next]) }}" class="btn btn-light border" title="Next month"><i class="bi bi-chevron-right"></i></a>
        </div>
        <a href="{{ route('dashboard', ['month' => 'all']) }}" class="btn {{ $isAll ? 'btn-dark' : 'btn-light border' }}">All time</a>
        <button onclick="window.print()" class="btn btn-light border" title="Print"><i class="bi bi-printer"></i></button>
        <a href="{{ route('entries.create') }}" class="btn btn-ust"><i class="bi bi-plus-lg me-1"></i> Add / scan DTR</a>
    </div>
</div>

{{-- Attendance bar --}}
@if ($s['total_days'])
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold"><i class="bi bi-graph-up-arrow text-ust me-1"></i> Attendance</span>
            <span class="fw-800 fs-5">{{ $attendance }}%</span>
        </div>
        <div class="progress" role="progressbar" aria-valuenow="{{ $attendance }}" aria-valuemin="0" aria-valuemax="100" style="height: 12px">
            <div class="progress-bar bg-ust" style="width: {{ $attendance }}%"></div>
        </div>
        <div class="small text-muted mt-2">
            @if ($s['absent'] === 0 && $s['late_days'] === 0)
                <i class="bi bi-stars text-ust"></i> Perfect record so far, no absences and no lates. Keep it up!
            @elseif ($s['late_days'] > 0)
                You were late on {{ $s['late_days'] }} {{ $s['late_days'] == 1 ? 'day' : 'days' }} for a total of {{ $s['late_minutes'] }} minutes.
            @else
                No lates. {{ $s['absent'] }} {{ $s['absent'] == 1 ? 'absence' : 'absences' }} recorded.
            @endif
        </div>
    </div>
</div>
@endif

{{-- Stat cards --}}
<div class="row g-3 mb-4">
    @foreach ($cards as [$title, $value, $sub, $icon, $bg, $fg])
        <div class="col-6 col-lg-3">
            <div class="card stat-card h-100">
                <div class="card-body d-flex flex-column flex-sm-row gap-2 gap-sm-3 align-items-start">
                    <div class="stat-icon flex-shrink-0" style="background: {{ $bg }}; color: {{ $fg }}"><i class="bi {{ $icon }}"></i></div>
                    <div class="min-w-0">
                        <div class="stat-label">{{ $title }}</div>
                        <div class="stat-value" style="color: {{ $fg }}">{{ $value }}</div>
                        <div class="small text-muted">{{ $sub }}</div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Daily record --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center py-3">
        <span><i class="bi bi-list-check text-ust me-1"></i> Daily record</span>
        <span class="badge rounded-pill bg-ust-soft text-dark">{{ $entries->count() }} {{ $entries->count() == 1 ? 'day' : 'days' }}</span>
    </div>
    @if ($entries->isEmpty())
        <div class="card-body text-center py-5 empty-state">
            <i class="bi bi-journal-plus d-block mb-2"></i>
            <h2 class="h5">No DTR yet for {{ $label }}</h2>
            <p class="text-muted">Type your days or snap a photo of your DTR sheet, and your summary will appear here.</p>
            <a href="{{ route('entries.create') }}" class="btn btn-ust"><i class="bi bi-plus-lg me-1"></i> Add your DTR</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light small text-uppercase">
                    <tr>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Schedule</th>
                        <th>Time in</th>
                        <th>Time out</th>
                        <th class="text-end">Late</th>
                        <th class="text-end">Undertime</th>
                        <th>Remarks</th>
                        <th class="no-print"></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($entries as $e)
                    <tr class="{{ $e->status === 'absent' ? 'row-absent' : ($e->late_minutes > 0 ? 'row-late' : '') }}">
                        <td class="text-nowrap fw-semibold">{{ $e->dateCarbon()->format('D, M j') }}</td>
                        <td><span class="badge rounded-pill badge-{{ $e->status }}">{{ $e->statusLabel() }}</span></td>
                        <td class="text-muted text-nowrap">{{ $e->sched_in && $e->sched_out ? $e->sched_in.' – '.$e->sched_out : '—' }}</td>
                        <td>{{ $e->time_in ?? '—' }}</td>
                        <td>{{ $e->time_out ?? '—' }}</td>
                        <td class="text-end text-nowrap">
                            @if ($e->late_minutes)<span class="fw-bold text-late"><i class="bi bi-alarm"></i> {{ $e->late_minutes }} min</span>
                            @elseif ($e->status !== 'absent')<span class="text-success small"><i class="bi bi-check-circle"></i> On time</span>
                            @else<span class="text-muted">—</span>@endif
                        </td>
                        <td class="text-end text-nowrap">{!! $e->undertime_minutes ? '<span class="text-late">'.$e->undertime_minutes.' min</span>' : '<span class="text-muted">—</span>' !!}</td>
                        <td class="text-muted small">
                            {{ $e->remarks }}
                            @if ($e->dtr_upload_id)
                                <a href="{{ route('uploads.show', $e->dtr_upload_id) }}" target="_blank" class="ms-1 text-nowrap" title="View scanned DTR"><i class="bi bi-image"></i> scan</a>
                            @endif
                        </td>
                        <td class="text-end text-nowrap no-print">
                            <a href="{{ route('entries.edit', $e) }}" class="btn btn-sm btn-light border" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('entries.destroy', $e) }}" class="d-inline" onsubmit="return confirm('Delete {{ $e->dateCarbon()->format('M j') }} from your DTR?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-light border text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="5">Total</td>
                        <td class="text-end text-late">{{ $s['late_minutes'] }} min</td>
                        <td class="text-end text-late">{{ $s['undertime_minutes'] }} min</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div>

{{-- Uploaded scans --}}
@if ($uploads->isNotEmpty())
<div class="card no-print">
    <div class="card-header py-3"><i class="bi bi-images text-ust me-1"></i> Your uploaded DTR scans</div>
    <ul class="list-group list-group-flush">
        @foreach ($uploads as $u)
            <li class="list-group-item d-flex align-items-center justify-content-between gap-3">
                <a href="{{ route('uploads.show', $u) }}" target="_blank" class="text-truncate"><i class="bi bi-file-earmark-image me-1"></i>{{ $u->original_name }}</a>
                <div class="d-flex align-items-center gap-2 small text-muted text-nowrap">
                    <span>{{ $u->entries_count }} {{ $u->entries_count == 1 ? 'day' : 'days' }} · {{ $u->created_at->format('M j, g:i A') }}</span>
                    <form method="POST" action="{{ route('uploads.destroy', $u) }}" onsubmit="return confirm('Remove this scanned file? Your saved days will stay.')">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-link text-danger p-0" title="Remove scan"><i class="bi bi-trash"></i></button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
</div>
@endif
@endsection

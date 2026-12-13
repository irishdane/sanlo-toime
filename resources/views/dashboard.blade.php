@extends('layouts.app')
@section('title', 'DTR Summary · Scholar DTR')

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

    $attendance = $s['total_days'] ? round($s['present'] / $s['total_days'] * 100) : null;

    $cards = [
        ['Days present', $s['present'], 'of '.$s['total_days'].' duty days'.($s['holiday'] ? ' · '.$s['holiday'].' holiday' : ''), 'bi-person-check', '#FFF6DA', '#9E6C00'],
        ['Regular schedule', $s['regular'], $s['regular_on_time'].' on time', 'bi-calendar-check', '#E7F6EC', '#1E7B45'],
        ['Swapped', $s['swap'], $s['swap'] == 1 ? 'day' : 'days', 'bi-arrow-left-right', '#EFEAFB', '#5A3FB0'],
        ['Change of schedule', $s['change_sched'], $s['change_sched'] == 1 ? 'day' : 'days', 'bi-shuffle', '#E3F1FA', '#0B6A92'],
        ['Absent', $s['absent'], $s['absent'] == 1 ? 'day' : 'days', 'bi-x-circle', '#FDE8EA', '#B42335'],
        ['Late', $s['late_days'].' '.($s['late_days'] == 1 ? 'day' : 'days'), $s['late_minutes'].' min total ('.DtrSummary::hm($s['late_minutes']).')', 'bi-alarm', '#FFEDD5', '#C2410C'],
        ['Undertime', $s['undertime_minutes'].' min', DtrSummary::hm($s['undertime_minutes']), 'bi-hourglass-split', '#FFF1E0', '#A35200'],
        ['Hours rendered', DtrSummary::hm($s['minutes_rendered']), 'time in → time out', 'bi-stopwatch', '#EEF0F3', '#2B2F36'],
    ];
@endphp

@section('content')
{{-- Welcome strip --}}
<div class="welcome-strip mb-4">
    <div class="row g-3 align-items-center">
        <div class="col-lg-4 d-flex align-items-center gap-3">
            <span class="icon-tile sm"><i class="bi bi-person-fill"></i></span>
            <div>
                <div class="eyebrow">Welcome back</div>
                <div class="big">{{ $greeting }}, <span class="gold text-uppercase">{{ $firstName }}</span>!</div>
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
                        @if ($s['absent'] === 0 && $s['late_days'] === 0) Perfect record: no absences, no lates
                        @else {{ $s['late_days'] }} late · {{ $s['absent'] }} absent @endif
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
<x-page-header icon="bi-bar-chart-fill" title="DTR Summary" :subtitle="'Your attendance for '.$label">
    <x-slot:actions>
        <div class="btn-group" role="group" aria-label="Choose month">
            <a href="{{ route('dashboard', ['month' => $prev]) }}" class="btn btn-white border" title="Previous month"><i class="bi bi-chevron-left"></i></a>
            <form method="GET" action="{{ route('dashboard') }}" class="d-flex">
                <input type="month" name="month" value="{{ $current->format('Y-m') }}" onchange="this.form.submit()"
                       class="form-control rounded-0 border-start-0 border-end-0" style="width: 11rem" aria-label="Month">
            </form>
            <a href="{{ route('dashboard', ['month' => $next]) }}" class="btn btn-white border" title="Next month"><i class="bi bi-chevron-right"></i></a>
        </div>
        <a href="{{ route('dashboard', ['month' => 'all']) }}" class="btn {{ $isAll ? 'btn-dark' : 'btn-white border' }}">All time</a>
        <button onclick="window.print()" class="btn btn-white border" title="Print summary"><i class="bi bi-printer"></i></button>
        <a href="{{ route('entries.create') }}" class="btn btn-ust"><i class="bi bi-plus-lg me-1"></i> Add DTR</a>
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
                <div class="small text-muted fw-normal">Every duty day you've saved for {{ $label }}</div>
            </div>
        </div>
        <span class="badge rounded-pill bg-ust-soft text-dark">{{ $entries->count() }} {{ $entries->count() == 1 ? 'day' : 'days' }}</span>
    </div>
    @if ($entries->isEmpty())
        <div class="card-body text-center py-5 empty-state">
            <i class="bi bi-journal-plus d-block mb-2"></i>
            <h2 class="h5">No DTR yet for {{ $label }}</h2>
            <p class="text-muted">Type your days or upload a photo of your DTR sheet, and your summary will appear here.</p>
            <a href="{{ route('entries.create') }}" class="btn btn-ust"><i class="bi bi-plus-lg me-1"></i> Add your DTR</a>
        </div>
    @else
        <div class="table-responsive">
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
                        <th class="no-print"></th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($entries as $e)
                    <tr class="{{ $e->status === 'absent' ? 'row-absent' : ($e->late_minutes > 0 ? 'row-late' : '') }}">
                        <td class="ps-3 text-nowrap fw-medium">{{ $e->dateCarbon()->format('D, M j') }}</td>
                        <td><span class="badge rounded-pill badge-{{ $e->status }}">{{ $e->statusLabel() }}</span></td>
                        <td class="text-muted text-nowrap">{{ $e->sched_in && $e->sched_out ? $e->sched_in.' – '.$e->sched_out : '—' }}</td>
                        <td>{{ $e->time_in ?? '—' }}</td>
                        <td>{{ $e->time_out ?? '—' }}</td>
                        <td class="text-end text-nowrap">
                            @if ($e->late_minutes)<span class="fw-semibold text-late">{{ $e->late_minutes }} min</span>
                            @elseif (! in_array($e->status, ['absent', 'holiday']))<span class="text-success small"><i class="bi bi-check-circle"></i> On time</span>
                            @else<span class="text-muted">—</span>@endif
                        </td>
                        <td class="text-end text-nowrap">{!! $e->undertime_minutes ? '<span class="text-late">'.$e->undertime_minutes.' min</span>' : '<span class="text-muted">—</span>' !!}</td>
                        <td class="text-muted small">
                            {{ $e->remarks }}
                            @if ($e->dtr_upload_id)
                                <a href="{{ route('uploads.show', $e->dtr_upload_id) }}" target="_blank" class="ms-1 text-nowrap" title="View scanned DTR"><i class="bi bi-image"></i> scan</a>
                            @endif
                        </td>
                        <td class="text-end text-nowrap pe-3 no-print">
                            <a href="{{ route('entries.edit', $e) }}" class="btn btn-sm btn-white border" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('entries.destroy', $e) }}" class="d-inline" onsubmit="return confirm('Delete {{ $e->dateCarbon()->format('M j') }} from your DTR?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-white border text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="fw-semibold">
                    <tr>
                        <td class="ps-3" colspan="5">Total</td>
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
    <div class="card-header py-3">
        <div class="section-head">
            <span class="icon-tile sm"><i class="bi bi-images"></i></span>
            <div>
                <div class="fw-semibold">Uploaded DTR scans</div>
                <div class="small text-muted fw-normal">Photos saved with your records</div>
            </div>
        </div>
    </div>
    <ul class="list-group list-group-flush">
        @foreach ($uploads as $u)
            <li class="list-group-item d-flex align-items-center justify-content-between gap-3 py-3">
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

@push('head')
<style>
    @media (min-width: 992px) { .divide-lg { border-left: 1px solid #3A3F47; padding-left: 1.5rem; } }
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
</script>
@endpush

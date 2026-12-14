@extends('layouts.app')
@section('title', 'Scholars · Scholar DTR')

@php
    use App\Support\DtrSummary;
    use Illuminate\Support\Carbon;

    $me = auth()->user();
    $current = Carbon::createFromFormat('Y-m-d', $month.'-01');
    $label = $current->format('F Y');
    $q = fn (array $extra) => route('team.index', array_filter($extra + ['section' => $sectionId ?: null, 'month' => $month], fn ($v) => $v !== null));
    $scope = $sectionId ? $sections->firstWhere('id', $sectionId)->name
        : ($me->isCoordinator() ? 'All sections' : ($sections->pluck('name')->join(', ') ?: 'No section assigned'));
@endphp

@section('content')
<x-page-header icon="bi-people-fill" title="Scholars" :subtitle="$scope.' · '.$label">
    <x-slot:actions>
        @if ($sections->count() > 1)
            <form method="GET" action="{{ route('team.index') }}" class="d-flex">
                <input type="hidden" name="month" value="{{ $month }}">
                <select name="section" class="form-select" onchange="this.form.submit()" aria-label="Section" style="min-width: 14rem">
                    <option value="">{{ $me->isCoordinator() ? 'All sections' : 'All my sections' }}</option>
                    @foreach ($sections as $sec)
                        <option value="{{ $sec->id }}" @selected($sectionId === $sec->id)>{{ $sec->name }}</option>
                    @endforeach
                </select>
            </form>
        @endif
        <div class="btn-group" role="group" aria-label="Choose month">
            <a href="{{ $q(['month' => $current->copy()->subMonth()->format('Y-m')]) }}" class="btn btn-white border" title="Previous month"><i class="bi bi-chevron-left"></i></a>
            <form method="GET" action="{{ route('team.index') }}" class="d-flex">
                @if ($sectionId)<input type="hidden" name="section" value="{{ $sectionId }}">@endif
                <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()"
                       class="form-control rounded-0 border-start-0 border-end-0" style="width: 11rem" aria-label="Month">
            </form>
            <a href="{{ $q(['month' => $current->copy()->addMonth()->format('Y-m')]) }}" class="btn btn-white border" title="Next month"><i class="bi bi-chevron-right"></i></a>
        </div>
        <button onclick="window.print()" class="btn btn-white border" title="Print"><i class="bi bi-printer"></i></button>
    </x-slot:actions>
</x-page-header>

@if ($me->isHead() && $sections->isEmpty())
    <div class="alert alert-warning">
        <i class="bi bi-info-circle me-1"></i> You don't have a section yet. Ask the coordinator to assign your section to your account.
    </div>
@endif

{{-- Waiting for confirmation --}}
@if ($pending->isNotEmpty())
<div class="card mb-4 no-print" style="border-left: 4px solid var(--ust-gold)">
    <div class="card-header py-3">
        <div class="section-head">
            <span class="icon-tile sm"><i class="bi bi-person-plus"></i></span>
            <div>
                <div class="fw-semibold">Waiting for your confirmation <span class="badge rounded-pill bg-ust-soft text-dark ms-1">{{ $pending->count() }}</span></div>
                <div class="small text-muted fw-normal">@if (auth()->user()->isCoordinator()) These scholars chose a section and are waiting to be confirmed. You or their Head Librarian can confirm them. @else These scholars chose your section. Confirm the ones who render duty with you, so you can see their DTR. @endif</div>
            </div>
        </div>
    </div>
    <ul class="list-group list-group-flush">
        @foreach ($pending as $p)
            <li class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
                <div>
                    <div class="fw-semibold">
                        @if ($me->isCoordinator())<a href="{{ route('team.scholar', $p) }}" class="text-decoration-none">{{ $p->name }}</a>
                        @else{{ $p->name }}@endif
                    </div>
                    <div class="small text-muted">{{ $p->email }}@if ($p->student_no) · {{ $p->student_no }}@endif · {{ $p->section->name }} · signed up {{ $p->created_at->format('M j, Y') }}</div>
                </div>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('team.decline', $p) }}" onsubmit="return confirm('{{ e(addslashes($p->name)) }} is not in {{ e(addslashes($p->section->name)) }}? They will be asked to choose their section again.')">
                        @csrf
                        <button class="btn btn-sm btn-white border text-danger"><i class="bi bi-x-lg me-1"></i>Not my scholar</button>
                    </form>
                    <form method="POST" action="{{ route('team.confirm', $p) }}">
                        @csrf
                        <button class="btn btn-sm btn-ust"><i class="bi bi-check2 me-1"></i>Confirm</button>
                    </form>
                </div>
            </li>
        @endforeach
    </ul>
</div>
@endif

{{-- Confirmed scholars --}}
<div class="card">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <div class="section-head">
            <span class="icon-tile sm"><i class="bi bi-table"></i></span>
            <div>
                <div class="fw-semibold">Attendance for {{ $label }}</div>
                <div class="small text-muted fw-normal">Click a scholar to see their full DTR and calendar.@unless (auth()->user()->isCoordinator()) View only.@endunless</div>
            </div>
        </div>
        <span class="badge rounded-pill bg-ust-soft text-dark">{{ $rows->count() }} {{ $rows->count() === 1 ? 'scholar' : 'scholars' }}</span>
    </div>
    @if ($rows->isEmpty())
        <div class="card-body text-center py-5 empty-state">
            <i class="bi bi-people d-block mb-2"></i>
            <h2 class="h5">No confirmed scholars yet</h2>
            <p class="text-muted mb-0">When scholars sign up and choose {{ $sectionId || $me->isHead() ? 'this section' : 'a section' }}, they appear above for confirmation.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Scholar</th>
                        @if ($me->isCoordinator() || $sections->count() > 1)<th class="d-none d-md-table-cell">Section</th>@endif
                        <th class="text-end">Present</th>
                        <th class="text-end">Absent</th>
                        <th class="text-end">Late</th>
                        <th class="text-end">Undertime</th>
                        <th class="text-end">Hours</th>
                        <th class="pe-3">Last entry</th>
                    </tr>
                </thead>
                <tbody>
                @foreach ($rows as ['scholar' => $sc, 'summary' => $s, 'last' => $last])
                    <tr>
                        <td class="ps-3">
                            <a href="{{ route('team.scholar', ['scholar' => $sc->id, 'month' => $month]) }}" class="fw-semibold text-decoration-none text-nowrap">{{ $sc->name }}</a>
                            @if ($sc->student_no)<div class="small text-muted">{{ $sc->student_no }}</div>@endif
                            @if ($me->isCoordinator() || $sections->count() > 1)<div class="small text-muted d-md-none">{{ $sc->section->name }}</div>@endif
                        </td>
                        @if ($me->isCoordinator() || $sections->count() > 1)<td class="small d-none d-md-table-cell">{{ $sc->section->name }}</td>@endif
                        <td class="text-end text-nowrap">{{ $s['present'] }}<span class="text-muted small"> / {{ $s['total_days'] }}</span></td>
                        <td class="text-end {{ $s['total_absent'] ? 'text-danger fw-semibold' : 'text-muted' }}">
                            {{ $s['total_absent'] }}
                            @if ($s['late_absences'])<div class="small text-muted fw-normal" title="Every {{ \App\Support\DtrSummary::lateMinutesPerAbsence() }} min late = 1 absent">incl. {{ $s['late_absences'] }} from lates</div>@endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($s['late_days'])<span class="text-late fw-semibold">{{ $s['late_days'] }} {{ $s['late_days'] == 1 ? 'day' : 'days' }}</span> <span class="small text-muted">· {{ $s['late_minutes'] }} min</span>
                            @else<span class="text-muted">0</span>@endif
                        </td>
                        <td class="text-end text-nowrap {{ $s['undertime_minutes'] ? 'text-late' : 'text-muted' }}">{{ $s['undertime_minutes'] }} min</td>
                        <td class="text-end text-nowrap">{{ DtrSummary::hm($s['minutes_rendered']) }}</td>
                        <td class="pe-3 small text-nowrap">
                            @if ($last){{ Carbon::parse($last)->format('M j') }}
                            @else<span class="badge rounded-pill badge-absent">No entries yet</span>@endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- Coordinator only: archived scholars --}}
@if ($archived->isNotEmpty())
<div class="card mt-4 no-print">
    <div class="card-header py-3 d-flex justify-content-between align-items-center">
        <div class="section-head">
            <span class="icon-tile sm"><i class="bi bi-archive"></i></span>
            <div>
                <div class="fw-semibold">Archived scholars</div>
                <div class="small text-muted fw-normal">They can't sign in. Their records are kept until you delete them.</div>
            </div>
        </div>
        <span class="badge rounded-pill bg-secondary">{{ $archived->count() }}</span>
    </div>
    <ul class="list-group list-group-flush">
        @foreach ($archived as $a)
            <li class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
                <div>
                    <a href="{{ route('team.scholar', $a) }}" class="fw-semibold text-decoration-none">{{ $a->name }}</a>
                    <div class="small text-muted">{{ $a->section?->name ?? 'No section' }} · archived {{ $a->archived_at->format('M j, Y') }}</div>
                </div>
                <div class="d-flex gap-2">
                    <form method="POST" action="{{ route('scholars.restore', $a) }}">@csrf
                        <button class="btn btn-sm btn-white border"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore</button>
                    </form>
                    @include('team._delete', ['scholar' => $a, 'small' => true])
                </div>
            </li>
        @endforeach
    </ul>
</div>
@endif
@endsection

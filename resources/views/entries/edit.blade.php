@extends('layouts.app')
@section('title', 'Edit entry · Scholar DTR')
@section('content')
<div class="row justify-content-center">
<div class="col-lg-7">
    <x-page-header icon="bi-pencil-square" title="Edit entry" :subtitle="$entry->dateCarbon()->format('l, F j, Y').($entry->shift > 1 ? ' · '.$entry->shiftLabel().' duty of the day' : '')">
        <x-slot:actions>
            <a href="{{ route('dashboard', ['month' => substr($entry->date, 0, 7)]) }}" class="btn btn-white border"><i class="bi bi-arrow-left me-1"></i> Back</a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('entries.update', $entry) }}" class="card card-accent">
        @csrf @method('PUT')
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-8 col-sm-4">
                    <label class="form-label fw-semibold" for="date">Date</label>
                    <input type="date" id="date" name="date" value="{{ old('date', $entry->date) }}" required class="form-control @error('date') is-invalid @enderror">
                </div>
                <div class="col-4 col-sm-2">
                    <label class="form-label fw-semibold" for="shift" title="For days with two or more duty times">Duty</label>
                    <select id="shift" name="shift" class="form-select">
                        @foreach (range(1, \App\Models\DtrEntry::MAX_SHIFTS) as $n)
                            <option value="{{ $n }}" @selected((int) old('shift', $entry->shift) === $n)>{{ [1 => '1st', 2 => '2nd', 3 => '3rd'][$n] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold" for="status">Status</label>
                    <select id="status" name="status" class="form-select">
                        @foreach ($statuses as $key => $label)
                            <option value="{{ $key }}" @selected(old('status', $entry->status) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold"><i class="bi bi-calendar-event text-ust"></i> Scheduled time</label>
                    <div class="input-group">
                        <input type="time" name="sched_in" value="{{ old('sched_in', $entry->sched_in) }}" class="form-control" aria-label="Scheduled in">
                        <span class="input-group-text">to</span>
                        <input type="time" name="sched_out" value="{{ old('sched_out', $entry->sched_out) }}" class="form-control" aria-label="Scheduled out">
                    </div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold"><i class="bi bi-clock text-ust"></i> Actual time</label>
                    <div class="input-group">
                        <input type="time" name="time_in" value="{{ old('time_in', $entry->time_in) }}" class="form-control" aria-label="Actual time in">
                        <span class="input-group-text">to</span>
                        <input type="time" name="time_out" value="{{ old('time_out', $entry->time_out) }}" class="form-control" aria-label="Actual time out">
                    </div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold" for="late_minutes">Late minutes</label>
                    <input type="number" min="0" id="late_minutes" name="late_minutes" value="{{ old('late_minutes', $entry->late_minutes) }}" class="form-control">
                    <div class="form-text">Counted automatically when there's a time in. Only type it if there isn't.</div>
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold" for="remarks">Remarks</label>
                    <input id="remarks" name="remarks" value="{{ old('remarks', $entry->remarks) }}" placeholder="e.g. swapped with Juan" class="form-control">
                </div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3">
            <a href="{{ route('dashboard', ['month' => substr($entry->date, 0, 7)]) }}" class="btn btn-light border">Cancel</a>
            <button class="btn btn-ust px-4"><i class="bi bi-check2 me-1"></i> Save changes</button>
        </div>
    </form>

    {{-- Other duty times on this day, e.g. 8–10am and 4–6pm --}}
    @php
        $openAdd = $errors->hasAny(['duty', 'duty_status', 'duty_sched_in', 'duty_sched_out', 'duty_time_in', 'duty_time_out', 'duty_remarks']);
        $hm = fn (?string $t) => $t ? \Illuminate\Support\Carbon::createFromFormat('H:i', substr($t, 0, 5))->format('g:i a') : '—';
    @endphp
    <div class="card mt-4" id="duties">
        <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <div class="fw-bold"><i class="bi bi-clock-history text-ust me-1"></i> Duty times on this day</div>
                <div class="small text-muted">Had two duties this day, like 8–10am and 4–6pm? Add the other one here.</div>
            </div>
            @if ($nextShift)
                <button type="button" class="btn btn-sm btn-outline-ust rounded-pill" data-bs-toggle="collapse" data-bs-target="#add-duty" aria-expanded="{{ $openAdd ? 'true' : 'false' }}">
                    <i class="bi bi-plus-lg me-1"></i> Add another duty on this day
                </button>
            @endif
        </div>
        <ul class="list-group list-group-flush">
            @foreach ($sameDay as $d)
                <li class="list-group-item d-flex flex-wrap align-items-center gap-2 {{ $d->id === $entry->id ? 'bg-ust-soft' : '' }}">
                    <span class="fw-semibold" style="min-width:5.5rem">{{ $d->shiftLabel() }} duty</span>
                    <span class="badge rounded-pill badge-{{ $d->status }}">{{ $d->statusLabel() }}</span>
                    <span class="small text-muted text-nowrap"><i class="bi bi-calendar-event"></i> {{ $hm($d->sched_in) }} – {{ $hm($d->sched_out) }}</span>
                    @unless (in_array($d->status, \App\Models\DtrEntry::NO_TIME_STATUSES, true))
                        <span class="small text-nowrap"><i class="bi bi-clock"></i> {{ $hm($d->time_in) }} – {{ $hm($d->time_out) }}</span>
                    @endunless
                    @if ($d->late_minutes)<span class="small fw-semibold text-late">{{ $d->late_minutes }} min late</span>@endif
                    <span class="ms-auto">
                        @if ($d->id === $entry->id)
                            <span class="small text-muted">editing above</span>
                        @else
                            <a href="{{ route('entries.edit', $d) }}" class="btn btn-sm btn-white border"><i class="bi bi-pencil"></i> Edit</a>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>

        @if ($nextShift)
            <form method="POST" action="{{ route('entries.add-duty', $entry) }}" id="add-duty" class="collapse {{ $openAdd ? 'show' : '' }} border-top">
                @csrf
                <div class="card-body p-4">
                    <div class="fw-bold mb-1">{{ [1 => '1st', 2 => '2nd', 3 => '3rd'][$nextShift] }} duty on {{ $entry->dateCarbon()->format('l, F j') }}</div>
                    <div class="small text-muted mb-3">
                        Type the times you had <strong>that day</strong>. This doesn't change My Schedule.
                        @if ($suggest) We filled in your usual {{ [1 => '1st', 2 => '2nd', 3 => '3rd'][$nextShift] }} duty time; change it if it was different. @endif
                    </div>
                    @error('duty')<div class="alert alert-danger py-2">{{ $message }}</div>@enderror
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold" for="duty_status">Status</label>
                            <select id="duty_status" name="duty_status" class="form-select">
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}" @selected(old('duty_status', 'regular') === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold" for="duty_remarks">Remarks</label>
                            <input id="duty_remarks" name="duty_remarks" value="{{ old('duty_remarks') }}" placeholder="e.g. extra duty, swapped with Juan" class="form-control">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold"><i class="bi bi-calendar-event text-ust"></i> Scheduled time</label>
                            <div class="input-group">
                                <input type="time" name="duty_sched_in" value="{{ old('duty_sched_in', $suggest['in'] ?? '') }}" class="form-control @error('duty_sched_in') is-invalid @enderror" aria-label="Scheduled in">
                                <span class="input-group-text">to</span>
                                <input type="time" name="duty_sched_out" value="{{ old('duty_sched_out', $suggest['out'] ?? '') }}" class="form-control @error('duty_sched_out') is-invalid @enderror" aria-label="Scheduled out">
                            </div>
                            @error('duty_sched_in')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                            @error('duty_sched_out')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold"><i class="bi bi-clock text-ust"></i> Actual time</label>
                            <div class="input-group">
                                <input type="time" name="duty_time_in" value="{{ old('duty_time_in') }}" class="form-control" aria-label="Actual time in">
                                <span class="input-group-text">to</span>
                                <input type="time" name="duty_time_out" value="{{ old('duty_time_out') }}" class="form-control" aria-label="Actual time out">
                            </div>
                            <div class="form-text">Late minutes are counted from these.</div>
                        </div>
                    </div>
                </div>
                <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3">
                    <button type="button" class="btn btn-light border" data-bs-toggle="collapse" data-bs-target="#add-duty">Cancel</button>
                    <button class="btn btn-ust px-4"><i class="bi bi-plus-lg me-1"></i> Add this duty</button>
                </div>
            </form>
        @else
            <div class="card-body small text-muted">This day already has {{ \App\Models\DtrEntry::MAX_SHIFTS }} duty times, the most allowed.</div>
        @endif
    </div>
</div>
</div>
@endsection

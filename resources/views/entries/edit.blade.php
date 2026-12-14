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
</div>
</div>
@endsection

@extends('layouts.app')
@section('title', 'My schedule · Scholar DTR')

@push('head')
<style>
    .day-row { transition: background .15s, opacity .15s; }
    .day-row.off { background: #fafafa; }
    .day-row.off .times { opacity: .45; }
    .day-row .form-switch .form-check-input { width: 2.6em; height: 1.4em; cursor: pointer; }
    .preset { border-radius: 50rem; }
</style>
@endpush

@section('content')
<div class="row justify-content-center">
<div class="col-lg-8">
    <x-page-header icon="bi-calendar-week-fill"
        :title="$firstTime ? 'Set up your duty schedule' : 'My Schedule'"
        subtitle="Turn on the days you have duty and set your time in and out. Lates and undertime are counted against this." />
    @if ($firstTime)
        <div class="alert bg-ust-soft border-0 d-flex gap-2 align-items-start">
            <i class="bi bi-info-circle-fill text-ust mt-1"></i>
            <div><strong>One more step.</strong> Save your weekly schedule to start using your DTR summary. You can change it anytime.</div>
        </div>
    @endif

    <form method="POST" action="{{ route('schedule.update') }}" class="card card-accent">
        @csrf @method('PUT')

        <div class="card-header py-3">
            <div class="small text-muted fw-semibold mb-2"><i class="bi bi-lightning-charge-fill text-ust"></i> Quick fill</div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" data-preset="1,2,3,4,5" class="preset btn btn-sm btn-outline-ust">Mon – Fri</button>
                <button type="button" data-preset="1,2,3,4,5,6" class="preset btn btn-sm btn-outline-ust">Mon – Sat</button>
                <button type="button" data-preset="1,2,3,4,5,6,7" class="preset btn btn-sm btn-outline-ust">Every day</button>
                <button type="button" data-preset="" class="preset btn btn-sm btn-outline-secondary">No duty</button>
                <button type="button" id="copy-first" class="btn btn-sm btn-ust rounded-pill"><i class="bi bi-files me-1"></i> Same time for all duty days</button>
            </div>
        </div>

        <ul class="list-group list-group-flush">
            @foreach ($days as $num => $name)
                @php
                    $old = old("days.$num");
                    $isDuty = $old !== null ? ! empty($old['duty']) : isset($schedule[$num]);
                    $in = $old['time_in'] ?? ($schedule[$num]['in'] ?? '');
                    $out = $old['time_out'] ?? ($schedule[$num]['out'] ?? '');
                @endphp
                <li class="list-group-item day-row py-3" data-day="{{ $num }}">
                    <div class="row g-2 align-items-center">
                        <div class="col-8 col-sm-4">
                            <div class="form-check form-switch d-flex align-items-center gap-2 mb-0">
                                <input type="hidden" name="days[{{ $num }}][duty]" value="0">
                                <input class="form-check-input duty mt-0" type="checkbox" role="switch" id="duty-{{ $num }}" name="days[{{ $num }}][duty]" value="1" @checked($isDuty)>
                                <label class="form-check-label fw-bold" for="duty-{{ $num }}">{{ $name }}</label>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 times order-last order-sm-0">
                            <div class="input-group input-group-sm">
                                <input type="time" name="days[{{ $num }}][time_in]" value="{{ $in }}" class="form-control t-in @error("days.$num.time_in") is-invalid @enderror" aria-label="{{ $name }} time in">
                                <span class="input-group-text">to</span>
                                <input type="time" name="days[{{ $num }}][time_out]" value="{{ $out }}" class="form-control t-out @error("days.$num.time_out") is-invalid @enderror" aria-label="{{ $name }} time out">
                            </div>
                        </div>
                        <div class="col-4 col-sm-2 text-end"><span class="hours small text-muted"></span></div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <span id="total" class="fw-semibold"></span>
            <button class="btn btn-ust btn-lg px-4">
                {{ $firstTime ? 'Save and continue' : 'Save schedule' }} <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </div>
    </form>
</div>
</div>
@endsection

@push('scripts')
<script>
const rows = [...document.querySelectorAll('.day-row')];
const toMin = (t) => { const m = /^(\d{1,2}):(\d{2})/.exec(t || ''); return m ? +m[1] * 60 + +m[2] : null; };
const hm = (min) => `${Math.floor(min / 60)}h${min % 60 ? ' ' + (min % 60) + 'm' : ''}`;
const parts = (r) => ({ duty: r.querySelector('.duty'), tin: r.querySelector('.t-in'), tout: r.querySelector('.t-out'), hours: r.querySelector('.hours') });

/** Times to give a day that was just ticked: copy the nearest duty day above it, else 08:00–17:00. */
function defaultTimes(row) {
    const prev = rows.slice(0, rows.indexOf(row)).reverse().map(parts).find(p => p.duty.checked && p.tin.value);
    return prev ? [prev.tin.value, prev.tout.value] : ['08:00', '17:00'];
}

function refresh() {
    let days = 0, total = 0;
    for (const r of rows) {
        const p = parts(r);
        p.tin.disabled = p.tout.disabled = !p.duty.checked;
        r.classList.toggle('off', !p.duty.checked);
        const a = toMin(p.tin.value), b = toMin(p.tout.value);
        if (!p.duty.checked) { p.hours.textContent = 'No duty'; continue; }
        days++;
        if (a !== null && b !== null && b > a) { p.hours.textContent = hm(b - a); total += b - a; }
        else p.hours.innerHTML = '<span class="text-danger fw-semibold">check times</span>';
    }
    document.getElementById('total').textContent = days
        ? `${days} duty day${days > 1 ? 's' : ''} · ${hm(total)} per week`
        : 'No duty days';
}

rows.forEach(r => {
    const p = parts(r);
    p.duty.addEventListener('change', () => {
        if (p.duty.checked && !p.tin.value) [p.tin.value, p.tout.value] = defaultTimes(r);
        refresh();
    });
    p.tin.addEventListener('input', refresh);
    p.tout.addEventListener('input', refresh);
});

document.querySelectorAll('.preset').forEach(btn => btn.addEventListener('click', () => {
    const on = btn.dataset.preset ? btn.dataset.preset.split(',').map(Number) : [];
    rows.forEach(r => {
        const p = parts(r);
        p.duty.checked = on.includes(+r.dataset.day);
        if (p.duty.checked && !p.tin.value) [p.tin.value, p.tout.value] = defaultTimes(r);
    });
    refresh();
}));

document.getElementById('copy-first').addEventListener('click', () => {
    const first = rows.map(parts).find(p => p.duty.checked && p.tin.value);
    if (!first) return alert('Tick at least one day and set its time first.');
    rows.map(parts).filter(p => p.duty.checked).forEach(p => { p.tin.value = first.tin.value; p.tout.value = first.tout.value; });
    refresh();
});

refresh();
</script>
@endpush

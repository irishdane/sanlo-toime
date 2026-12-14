@extends('layouts.app')
@section('title', 'My schedule · Scholar DTR')

@push('head')
<style>
    .day-row { transition: background .15s, opacity .15s; }
    .day-row.off { background: #fafafa; }
    .day-row.off .times, .day-row.off .add-time { opacity: .45; pointer-events: none; }
    .day-row .form-switch .form-check-input { width: 2.6em; height: 1.4em; cursor: pointer; }
    .preset { border-radius: 50rem; }
    .add-time { font-size: .8rem; }
    .time-pair + .time-pair { margin-top: .4rem; }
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
                <button type="button" id="copy-first" class="btn btn-sm btn-ust rounded-pill"><i class="bi bi-files me-1"></i> Same times for all duty days</button>
            </div>
            <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> Two duties in one day, like <strong>8–10am</strong> and <strong>4–6pm</strong>? Use <strong>+ Add another time</strong> on that day.</div>
        </div>

        <ul class="list-group list-group-flush">
            @foreach ($days as $num => $name)
                @php
                    $old = old("days.$num");
                    $isDuty = $old !== null ? ! empty($old['duty']) : isset($schedule[$num]);
                    $times = $old !== null
                        ? array_values($old['times'] ?? [['in' => '', 'out' => '']])
                        : ($schedule[$num] ?? [['in' => '', 'out' => '']]);
                @endphp
                <li class="list-group-item day-row py-3" data-day="{{ $num }}">
                    <div class="row g-2 align-items-start">
                        <div class="col-8 col-sm-4 pt-1">
                            <div class="form-check form-switch d-flex align-items-center gap-2 mb-0">
                                <input type="hidden" name="days[{{ $num }}][duty]" value="0">
                                <input class="form-check-input duty mt-0" type="checkbox" role="switch" id="duty-{{ $num }}" name="days[{{ $num }}][duty]" value="1" @checked($isDuty)>
                                <label class="form-check-label fw-bold" for="duty-{{ $num }}">{{ $name }}</label>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6 order-last order-sm-0">
                            <div class="times">
                                @foreach ($times as $k => $t)
                                    <div class="time-pair d-flex gap-1 align-items-center">
                                        <div class="input-group input-group-sm">
                                            <input type="time" name="days[{{ $num }}][times][{{ $k }}][in]" value="{{ $t['in'] ?? '' }}" class="form-control t-in @error("days.$num.times.$k.in") is-invalid @enderror" aria-label="{{ $name }} time in">
                                            <span class="input-group-text">to</span>
                                            <input type="time" name="days[{{ $num }}][times][{{ $k }}][out]" value="{{ $t['out'] ?? '' }}" class="form-control t-out @error("days.$num.times.$k.out") is-invalid @enderror" aria-label="{{ $name }} time out">
                                        </div>
                                        <button type="button" class="btn btn-sm btn-light border text-danger remove-time {{ $k === 0 ? 'invisible' : '' }}" title="Remove this time" aria-label="Remove this time"><i class="bi bi-x-lg"></i></button>
                                    </div>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-link btn-sm p-0 mt-1 add-time"><i class="bi bi-plus-circle"></i> Add another time</button>
                        </div>
                        <div class="col-4 col-sm-2 text-end pt-1"><span class="hours small text-muted"></span></div>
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
const MAX_TIMES = @json($maxTimes);
const rows = [...document.querySelectorAll('.day-row')];
const toMin = (t) => { const m = /^(\d{1,2}):(\d{2})/.exec(t || ''); return m ? +m[1] * 60 + +m[2] : null; };
const hm = (min) => `${Math.floor(min / 60)}h${min % 60 ? ' ' + (min % 60) + 'm' : ''}`;
const duty = (r) => r.querySelector('.duty');
const pairs = (r) => [...r.querySelectorAll('.time-pair')].map(p => ({ el: p, tin: p.querySelector('.t-in'), tout: p.querySelector('.t-out') }));

/** Times as [[in, out], …] of the nearest duty day above this one, else one 08:00–17:00. */
function defaultTimes(row) {
    const prev = rows.slice(0, rows.indexOf(row)).reverse().find(r => duty(r).checked && pairs(r)[0].tin.value);
    return prev ? pairs(prev).map(p => [p.tin.value, p.tout.value]) : [['08:00', '17:00']];
}

/** Keeps field names in order (times[0], times[1], …) after adding or removing a time. */
function renumber(row) {
    const day = row.dataset.day;
    pairs(row).forEach((p, k) => {
        p.tin.name = `days[${day}][times][${k}][in]`;
        p.tout.name = `days[${day}][times][${k}][out]`;
        p.el.querySelector('.remove-time').classList.toggle('invisible', k === 0);
    });
    row.querySelector('.add-time').classList.toggle('d-none', pairs(row).length >= MAX_TIMES);
}

function addPair(row, tin = '', tout = '') {
    const first = pairs(row)[0].el;
    const el = first.cloneNode(true);
    el.querySelectorAll('input').forEach(i => { i.value = ''; i.classList.remove('is-invalid'); });
    el.querySelector('.t-in').value = tin;
    el.querySelector('.t-out').value = tout;
    row.querySelector('.times').appendChild(el);
    renumber(row);
    return el;
}

function setTimes(row, list) {
    pairs(row).slice(1).forEach(p => p.el.remove());
    const [first, ...rest] = list;
    pairs(row)[0].tin.value = first[0];
    pairs(row)[0].tout.value = first[1];
    rest.forEach(([a, b]) => addPair(row, a, b));
    renumber(row);
}

function refresh() {
    let days = 0, total = 0;
    for (const r of rows) {
        const on = duty(r).checked;
        r.querySelectorAll('.times input, .remove-time').forEach(i => i.disabled = !on);
        r.classList.toggle('off', !on);
        const hours = r.querySelector('.hours');
        if (!on) { hours.textContent = 'No duty'; continue; }
        days++;
        let dayMin = 0, ok = true;
        const ps = pairs(r);
        ps.forEach((p, k) => {
            const a = toMin(p.tin.value), b = toMin(p.tout.value);
            if (a === null || b === null || b <= a) ok = false; else dayMin += b - a;
            if (k > 0 && a !== null && toMin(ps[k - 1].tout.value) !== null && a < toMin(ps[k - 1].tout.value)) ok = false;
        });
        if (ok) {
            total += dayMin;
            hours.textContent = hm(dayMin) + (ps.length > 1 ? ` · ${ps.length} duties` : '');
        } else {
            hours.innerHTML = '<span class="text-danger fw-semibold">check times</span>';
        }
    }
    document.getElementById('total').textContent = days
        ? `${days} duty day${days > 1 ? 's' : ''} · ${hm(total)} per week`
        : 'No duty days';
}

rows.forEach(r => {
    renumber(r);
    duty(r).addEventListener('change', () => {
        if (duty(r).checked && !pairs(r)[0].tin.value) setTimes(r, defaultTimes(r));
        refresh();
    });
    r.querySelector('.add-time').addEventListener('click', () => {
        const last = pairs(r).at(-1);
        const start = toMin(last.tout.value);
        // Suggest a 2-hour duty starting an hour after the last one ends.
        const fmt = (m) => `${String(Math.floor(m / 60) % 24).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;
        const el = addPair(r, start !== null ? fmt(Math.min(start + 60, 21 * 60)) : '', start !== null ? fmt(Math.min(start + 180, 23 * 60)) : '');
        el.querySelector('.t-in').focus();
        refresh();
    });
    r.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove-time');
        if (btn) { btn.closest('.time-pair').remove(); renumber(r); refresh(); }
    });
    r.addEventListener('input', refresh);
});

document.querySelectorAll('.preset').forEach(btn => btn.addEventListener('click', () => {
    const on = btn.dataset.preset ? btn.dataset.preset.split(',').map(Number) : [];
    rows.forEach(r => {
        duty(r).checked = on.includes(+r.dataset.day);
        if (duty(r).checked && !pairs(r)[0].tin.value) setTimes(r, defaultTimes(r));
    });
    refresh();
}));

document.getElementById('copy-first').addEventListener('click', () => {
    const first = rows.find(r => duty(r).checked && pairs(r)[0].tin.value);
    if (!first) return alert('Tick at least one day and set its time first.');
    const times = pairs(first).map(p => [p.tin.value, p.tout.value]);
    rows.filter(r => duty(r).checked && r !== first).forEach(r => setTimes(r, times));
    refresh();
});

refresh();
</script>
@endpush

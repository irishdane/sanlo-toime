@extends('layouts.app')
@section('title', 'Add DTR · Scholar DTR')

@push('head')
    <style>
        .day-card { border-left: 4px solid #e9ecef; }
        .day-card.flash { animation: day-flash 1.8s ease-out; }
        .day-card.is-split + .day-card.is-split[data-shift="2"], .day-card.is-split + .day-card.is-split[data-shift="3"] { margin-top: -.35rem; border-top-style: dashed; }
        .duty-tag { background: #FFF3C4; color: #7A5300; border-radius: 999px; padding: 0 .4rem; text-transform: none; letter-spacing: 0; }
        @keyframes day-flash { 0%, 40% { box-shadow: 0 0 0 3px var(--ust-gold, #FDB813); } 100% { box-shadow: none; } }
        .add-bar { background: #FFFBEB; border: 1px dashed #F5D277; }
        .add-bar .chip { border: 1px solid #F5D277; background: #fff; border-radius: 999px; padding: .15rem .6rem; margin: .15rem .2rem 0 0; font-size: .8rem; }
        .add-bar .chip:hover { background: var(--ust-gold, #FDB813); }
        .day-card.is-late { border-left-color: #F08C00; background: #FFFAF0; }
        .day-card.is-absent { border-left-color: #DC3545; background: #FFF7F8; }
        .day-card.is-holiday { border-left-color: #9CA3AF; background: #F8F9FA; }
        .day-card .form-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .03em; color: #6c757d; font-weight: 700; margin-bottom: .15rem; }
        .scan-drop { border: 2px dashed var(--ust-gold); border-radius: 1rem; background: var(--ust-gold-soft); cursor: pointer; transition: background .15s; }
        .scan-drop:hover { background: #FFEDB3; }
        #scan-preview { max-height: 220px; object-fit: contain; }
    </style>
@endpush

@section('content')
<x-page-header icon="bi-plus-square-fill" title="Add DTR" subtitle="Type your days or upload a photo of your DTR, review them, then save. Days you already saved are updated.">
    <x-slot:actions>
        <a href="{{ route('dashboard') }}" class="btn btn-white border"><i class="bi bi-arrow-left me-1"></i> Back to summary</a>
    </x-slot:actions>
</x-page-header>

<form id="dtr-form" method="POST" action="{{ route('entries.store') }}" enctype="multipart/form-data">
    @csrf

    <div class="row g-3 mb-3">
        {{-- Step 1 --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 d-flex align-items-center gap-2 mb-3"><span class="step-num">1</span> Choose the month</h2>
                    <input type="month" id="month" value="{{ now()->format('Y-m') }}" class="form-control form-control-lg mb-3" aria-label="Month">
                    <div class="d-grid gap-2">
                        <button type="button" id="fill-weekdays" class="btn btn-ust"><i class="bi bi-magic me-1"></i> Fill my duty days</button>
                        <div class="d-flex gap-2">
                            <button type="button" id="add-row" class="btn btn-outline-ust flex-fill"><i class="bi bi-plus-lg"></i> Add one day</button>
                            <button type="button" id="clear-rows" class="btn btn-outline-danger" title="Clear all rows"><i class="bi bi-eraser"></i> Clear</button>
                        </div>
                    </div>
                    <div class="bg-ust-soft rounded-3 p-3 mt-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="fw-bold"><i class="bi bi-calendar-week me-1"></i> My duty schedule</span>
                            <a href="{{ route('schedule.edit') }}">change</a>
                        </div>
                        @php
                            $clock = fn ($t) => \Illuminate\Support\Carbon::createFromFormat('H:i', substr($t, 0, 5))->format('g:i a');
                        @endphp
                        @forelse ($user->dutySchedules->groupBy('day') as $day => $times)
                            <div class="d-flex justify-content-between gap-2">
                                <span>{{ \App\Models\DutySchedule::DAYS[$day] }}</span>
                                <span class="text-end">
                                    @foreach ($times as $d)<span class="text-nowrap">{{ $clock($d->time_in) }} – {{ $clock($d->time_out) }}</span>@if (! $loop->last)<br>@endif @endforeach
                                </span>
                            </div>
                        @empty
                            <div class="text-muted">No duty days set. Rows start without a schedule.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Step 2 --}}
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 d-flex align-items-center gap-2 mb-3"><span class="step-num">2</span> Scan your DTR <span class="text-muted fw-normal small">(optional)</span></h2>
                    <div class="row g-3 align-items-center">
                        <div class="col-md">
                            <label for="scan" class="scan-drop d-block text-center p-4 mb-0">
                                <i class="bi bi-camera-fill fs-1 text-ust d-block"></i>
                                <span class="fw-bold d-block">Take a photo or choose an image</span>
                                <span class="small text-muted">JPG or PNG, up to 10 MB</span>
                                <span id="scan-name" class="d-block small fw-semibold mt-1"></span>
                            </label>
                            <input type="file" name="scan" id="scan" accept="image/*" capture="environment" class="d-none">
                            <div class="small text-muted mt-2"><i class="bi bi-lightbulb text-ust"></i> Take the photo straight on, in good light, with the whole sheet showing.
                                @if ($aiReader) Handwriting is read automatically; any row with a time counts as a duty day. Always check the results.
                                @else Each line should start with the day number followed by the times (printed text reads best). @endif</div>

                            <div id="ocr-progress" class="d-none mt-3">
                                <div class="progress" style="height: 10px"><div id="ocr-bar" class="progress-bar progress-bar-striped progress-bar-animated bg-ust" style="width: 0%"></div></div>
                                <div id="ocr-status" class="small text-muted mt-1">Reading…</div>
                            </div>
                            <details id="ocr-raw-wrap" class="d-none mt-2 small">
                                <summary class="text-muted">Show text read from the image</summary>
                                <pre id="ocr-raw" class="bg-light p-2 rounded mt-2 mb-0" style="max-height: 12rem; white-space: pre-wrap"></pre>
                            </details>
                        </div>
                        <div class="col-md-4 text-center">
                            <img id="scan-preview" class="d-none img-fluid rounded border" alt="Preview of your DTR">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Step 3 --}}
    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h2 class="h6 d-flex align-items-center gap-2 mb-0"><span class="step-num">3</span> Check &amp; save <span id="row-count" class="text-muted fw-normal small"></span></h2>
            <div id="live-summary" class="small"></div>
        </div>
        <div class="card-body pb-0">
            <div class="alert alert-light border small py-2 mb-3">
                <i class="bi bi-info-circle text-ust"></i>
                For <strong>swapped</strong> or <strong>changed</strong> days, enter that day's schedule (the yellow boxes) so late minutes are counted right.
                No time in? You can type the late minutes yourself.
            </div>
            <div id="rows" class="d-grid gap-2"></div>
            <div id="empty" class="text-center text-muted py-5 empty-state">
                <i class="bi bi-calendar2-plus d-block mb-2"></i>
                No days yet. Click <strong>Fill my duty days</strong>, scan your DTR, or add a day below.
            </div>

            {{-- Add a day by hand: for days the scan missed or read wrong --}}
            <div class="add-bar rounded-3 p-3 mt-3 mb-3">
                <div class="d-flex flex-wrap align-items-end gap-2">
                    <div class="flex-grow-1" style="max-width: 24rem">
                        <label class="form-label small fw-semibold mb-1" for="add-date"><i class="bi bi-plus-circle text-ust"></i> Missing a day? Add it by hand</label>
                        <div class="input-group">
                            <input type="date" id="add-date" class="form-control" aria-label="Date to add">
                            <button type="button" id="add-date-btn" class="btn btn-ust"><i class="bi bi-plus-lg me-1"></i>Add day</button>
                        </div>
                    </div>
                    <div class="small text-muted pb-1">Picked a date that's already listed? It jumps to that day so you can fix it.</div>
                </div>
                <div id="missing" class="small mt-2"></div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3">
            <a href="{{ route('dashboard') }}" class="btn btn-link text-muted">Cancel</a>
            <button class="btn btn-ust btn-lg px-4"><i class="bi bi-check2-circle me-1"></i> Save DTR</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
const STATUSES = @json($statuses);
const AI_READER = @json($aiReader);
// Weekly duty schedule: { "1": [{in, out}, {in, out}], … } with 1 = Monday … 7 = Sunday; missing day = no duty.
// A day can have several duty times (e.g. 08:00–10:00 and 16:00–18:00): each one is its own row ("shift" 1, 2, …).
const WEEK = @json((object) $user->scheduleMap());
const MAX_SHIFTS = @json(\App\Models\DtrEntry::MAX_SHIFTS);
const isoDay = (date) => new Date(date + "T00:00").getDay() || 7;
const timesOf = (date) => WEEK[isoDay(date)] || [];
const schedOf = (date, shift = 1) => timesOf(date)[shift - 1] || null;
const ORD = ['', '1st', '2nd', '3rd'];
let rows = @json(array_values(old('rows', []))).map(r => ({ ...r, shift: +r.shift || 1 }));

const $ = (id) => document.getElementById(id);
const toMin = (t) => { const m = /^(\d{1,2}):(\d{2})/.exec(t || ''); return m ? (+m[1]) * 60 + (+m[2]) : null; };
const pad = (n) => String(n).padStart(2, '0');
const fmt = (min) => `${pad(Math.floor(min / 60))}:${pad(min % 60)}`;
const NO_TIME = ['absent', 'holiday']; // days with no times on purpose
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function newRow(date, extra = {}) {
    const shift = +extra.shift || 1;
    const s = schedOf(date, shift);
    return { date, shift, status: 'regular', sched_in: s?.in ?? "", sched_out: s?.out ?? "", time_in: '', time_out: '', late_minutes: '', remarks: '', ...extra, shift };
}

const byDateShift = (a, b) => a.date.localeCompare(b.date) || a.shift - b.shift;
const rowsOn = (date) => rows.filter(r => r.date === date);
/** The lowest duty number (1, 2, 3) not used yet on that date, or null if the day is full. */
function freeShift(date, except = null) {
    const used = rows.filter(r => r.date === date && r !== except).map(r => r.shift);
    for (let n = 1; n <= MAX_SHIFTS; n++) if (!used.includes(n)) return n;
    return null;
}

/**
 * Scanned rows for one date → duty numbers. With two scheduled times (8–10am, 4–6pm), a row
 * timed 4:02pm goes to the 4pm duty even if the morning row is missing; otherwise in time order.
 */
function assignShifts(date, list) {
    const sched = timesOf(date);
    const free = [...Array(MAX_SHIFTS).keys()].map(k => k + 1);
    const take = (n) => free.splice(free.indexOf(n), 1)[0];
    list.sort((a, b) => (toMin(a.time_in) ?? 9999) - (toMin(b.time_in) ?? 9999));
    for (const r of list) {
        if (!free.length) { r.shift = null; continue; }
        const tin = toMin(r.time_in);
        if (sched.length > 1 && tin !== null) {
            const best = free.filter(n => sched[n - 1])
                .sort((a, b) => Math.abs(tin - toMin(sched[a - 1].in)) - Math.abs(tin - toMin(sched[b - 1].in)))[0];
            r.shift = take(best ?? free[0]);
        } else {
            r.shift = take(free[0]);
        }
        const s = schedOf(date, r.shift);
        r.sched_in = s?.in ?? ''; r.sched_out = s?.out ?? '';
        useOwnSchedule(r);
    }
    return list.filter(r => r.shift);
}

/** Same rule as the server: late = time in − scheduled in (never negative). */
function lateOf(r) {
    if (NO_TIME.includes(r.status)) return 0;
    const si = toMin(r.sched_in), ti = toMin(r.time_in);
    if (si !== null && ti !== null) return Math.max(0, ti - si);
    return r.late_minutes === '' ? 0 : +r.late_minutes;
}

/** Swapped / changed days have a different schedule: clear the regular one so the scholar types the real one. */
function useOwnSchedule(r) {
    const s = schedOf(r.date, r.shift);
    if (['swap', 'change_sched'].includes(r.status) && s && r.sched_in === s.in && r.sched_out === s.out) {
        r.sched_in = ''; r.sched_out = '';
    } else if (r.status === 'regular' && s && !r.sched_in && !r.sched_out) {
        r.sched_in = s.in; r.sched_out = s.out;
    }
}

function upsert(row) {
    row.shift = +row.shift || 1;
    const i = rows.findIndex(r => r.date === row.date && r.shift === row.shift);
    if (i >= 0) rows[i] = { ...rows[i], ...row }; else rows.push(row);
    rows.sort(byDateShift);
}

function render() {
    const body = $('rows');
    body.innerHTML = rows.map((r, i) => {
        const absent = NO_TIME.includes(r.status); // absent or holiday: no times
        const computed = toMin(r.sched_in) !== null && toMin(r.time_in) !== null;
        const late = lateOf(r);
        const day = new Date(r.date + 'T00:00').toLocaleDateString('en', { weekday: 'long' });
        const opt = Object.entries(STATUSES).map(([k, v]) => `<option value="${k}" ${k === r.status ? 'selected' : ''}>${v}</option>`).join('');
        const inp = (f, type = 'time', dis = false, cls = '', extra = '') =>
            `<input type="${type}" name="rows[${i}][${f}]" value="${esc(r[f])}" data-i="${i}" data-f="${f}" ${dis ? 'disabled' : ''} ${extra}
                class="form-control form-control-sm ${cls}">`;
        const needs = (f) => !absent && !r[f] ? 'needs-input' : '';
        const lateCell = absent
            ? `<span class="badge rounded-pill badge-${r.status}">${r.status === 'holiday' ? 'Holiday' : 'Absent'}</span>`
            : computed
                ? (late ? `<span class="fw-bold text-late"><i class="bi bi-alarm"></i> ${late} min late</span>`
                        : `<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> On time</span>`)
                : inp('late_minutes', 'number', false, '', 'min="0" placeholder="min" style="max-width:6rem"');

        const future = r.date > TODAY ? ` <span class="text-danger text-nowrap" title="This date hasn't happened yet. Check the month and year.">· future date</span>` : '';
        const several = rowsOn(r.date).length > 1 || r.shift > 1;
        const dutyTag = several ? ` <span class="duty-tag">${ORD[r.shift] ?? r.shift + 'th'} duty</span>` : '';
        const canAddMore = !absent && rowsOn(r.date).length < MAX_SHIFTS && r === rowsOn(r.date).at(-1);

        return `<div class="card day-card ${several ? 'is-split' : ''} ${absent ? 'is-' + r.status : late > 0 ? 'is-late' : ''}" data-date="${esc(r.date)}" data-shift="${r.shift}">
            <div class="card-body py-2 px-3">
                <input type="hidden" name="rows[${i}][shift]" value="${r.shift}">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label">${day}${dutyTag}${future}</label>${inp('date', 'date')}
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label">Status</label>
                        <select name="rows[${i}][status]" data-i="${i}" data-f="status" class="form-select form-select-sm">${opt}</select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Schedule</label>
                        <div class="input-group input-group-sm">${inp('sched_in', 'time', absent, needs('sched_in'))}<span class="input-group-text">to</span>${inp('sched_out', 'time', absent, needs('sched_out'))}</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label">Actual time in / out</label>
                        <div class="input-group input-group-sm">${inp('time_in', 'time', absent)}<span class="input-group-text">to</span>${inp('time_out', 'time', absent)}</div>
                    </div>
                    <div class="col-4 col-md-2 text-nowrap">
                        <label class="form-label">Late</label>
                        <div class="small" style="min-height:31px; display:flex; align-items:center">
                            ${computed || absent ? `<input type="hidden" name="rows[${i}][late_minutes]" value="">` : ''}${lateCell}
                        </div>
                    </div>
                    <div class="col-5 col-md-3">
                        <label class="form-label">Remarks</label>${inp('remarks', 'text', false, '', 'placeholder="optional"')}
                    </div>
                    <div class="col-3 col-md-1 d-flex gap-1 justify-content-end">
                        ${canAddMore ? `<button type="button" data-more="${esc(r.date)}" class="btn btn-sm btn-light border" title="Add another duty time on this day (e.g. 4–6pm)"><i class="bi bi-plus-lg"></i><span class="d-md-none ms-1">time</span></button>` : ''}
                        <button type="button" data-del="${i}" class="btn btn-sm btn-light border text-danger" title="Remove this ${several ? 'duty time' : 'day'}"><i class="bi bi-trash" data-del="${i}"></i></button>
                    </div>
                </div>
            </div>
        </div>`;
    }).join('');

    $('empty').classList.toggle('d-none', rows.length > 0);

    // Counted by day, like the summary: a day with two duty times is still one day.
    const dates = [...new Set(rows.map(r => r.date))];
    const onDate = (d) => rows.filter(r => r.date === d);
    const holidays = dates.filter(d => onDate(d).every(r => r.status === 'holiday')).length;
    const absentDays = dates.filter(d => { const own = onDate(d).filter(r => r.status !== 'holiday'); return own.length && own.every(r => r.status === 'absent'); }).length;
    const presentDays = dates.filter(d => onDate(d).some(r => !NO_TIME.includes(r.status))).length;
    const lateDays = dates.filter(d => onDate(d).some(r => lateOf(r) > 0)).length;
    const lateMin = rows.reduce((s, r) => s + lateOf(r), 0);
    $('row-count').textContent = rows.length
        ? `(${dates.length} day${dates.length > 1 ? 's' : ''}${rows.length > dates.length ? ` · ${rows.length} duty times` : ''})`
        : '';
    $('live-summary').innerHTML = rows.length
        ? `<span class="badge rounded-pill badge-regular">Present ${presentDays}</span>
           <span class="badge rounded-pill badge-absent">Absent ${absentDays}</span>
           ${holidays ? `<span class="badge rounded-pill badge-holiday">Holiday ${holidays}</span>` : ''}
           <span class="badge rounded-pill" style="background:#FFE8D9;color:#D9480F">Late ${lateDays} day(s) · ${lateMin} min</span>`
        : '';

    renderAddBar();
}

/* ---------- Adding a day by hand ---------- */

const TODAY = @json(now()->toDateString());

/** Duty days of the chosen month, up to today, missing a row (or missing one of their duty times). */
function missingDutyDays() {
    const { y, m, days } = monthParts();
    const out = [];
    for (let d = 1; d <= days; d++) {
        const date = `${y}-${pad(m)}-${pad(d)}`;
        if (date > TODAY) break;
        const have = rowsOn(date);
        // A holiday or absence covers the whole day.
        if (have.some(r => NO_TIME.includes(r.status))) continue;
        if (timesOf(date).length > have.length) out.push(date);
    }
    return out;
}

/** Rows to add for a date: each scheduled duty time not listed yet (or one blank row on a no-duty day). */
function missingRowsFor(date) {
    const have = rowsOn(date).map(r => r.shift);
    const n = Math.max(1, timesOf(date).length);
    const out = [];
    for (let s = 1; s <= n; s++) if (!have.includes(s)) out.push(newRow(date, { shift: s }));
    return out;
}

function renderAddBar() {
    const missing = missingDutyDays();
    const label = (date) => new Date(date + 'T00:00').toLocaleDateString('en', { weekday: 'short', month: 'short', day: 'numeric' });

    // Suggest the first missing duty day, else the day after the last row, else the 1st of the month.
    const { y, m } = monthParts();
    if (!$('add-date').value || rows.some(r => r.date === $('add-date').value)) {
        const last = rows.length ? rows[rows.length - 1].date : null;
        const next = last ? new Date(new Date(last + 'T00:00').getTime() + 86400000) : null;
        $('add-date').value = missing[0]
            ?? (next ? `${next.getFullYear()}-${pad(next.getMonth() + 1)}-${pad(next.getDate())}` : `${y}-${pad(m)}-01`);
    }

    $('missing').innerHTML = !Object.keys(WEEK).length || !rows.length ? ''
        : missing.length
            ? `<span class="text-muted">Duty days with no row yet:</span>
               ${missing.map(d => {
                   const part = rowsOn(d).length ? ' (other time)' : '';
                   return `<button type="button" class="chip" data-add="${d}" title="Add ${label(d)}${part}"><i class="bi bi-plus"></i>${label(d)}${part}</button>`;
               }).join('')}`
            : `<span class="text-success"><i class="bi bi-check-circle-fill"></i> Every duty day up to today has a row.</span>`;
}

/** Scrolls to a row, highlights it and puts the cursor in Time in. */
function focusRow(date, shift) {
    const card = document.querySelector(`.day-card[data-date="${date}"][data-shift="${shift}"]`)
        || document.querySelector(`.day-card[data-date="${date}"]`);
    if (!card) return;
    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    card.classList.remove('flash'); void card.offsetWidth; card.classList.add('flash');
    card.querySelector('[data-f="time_in"]:not([disabled])')?.focus({ preventScroll: true });
}

/** Adds the date with all its scheduled duty times (or jumps to it if it's already complete). */
function addDay(date) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(date || '')) { $('add-date').focus(); return; }
    const added = rowsOn(date).some(r => NO_TIME.includes(r.status)) ? [] : missingRowsFor(date);
    added.forEach(upsert);
    if (added.length) render();
    focusRow(date, added[0]?.shift ?? 1);
}

/** "+ time" on a card: another duty time on the same day (its next scheduled time, if any). */
function addAnotherTime(date) {
    const shift = freeShift(date);
    if (!shift) return alert(`A day can have at most ${MAX_SHIFTS} duty times.`);
    const prev = rowsOn(date).at(-1);
    upsert(newRow(date, { shift, status: prev && !NO_TIME.includes(prev.status) ? prev.status : 'regular' }));
    render();
    focusRow(date, shift);
}

$('add-date-btn').onclick = () => addDay($('add-date').value);
$('add-date').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); addDay($('add-date').value); } });
document.addEventListener('click', (e) => {
    const chip = e.target.closest('[data-add]');
    if (chip) addDay(chip.dataset.add);
    const more = e.target.closest('[data-more]');
    if (more) addAnotherTime(more.dataset.more);
});

// Keep JS state in sync while typing; re-render (late minutes, colours) once a field is committed.
document.addEventListener('input', (e) => {
    const { i, f } = e.target.dataset;
    if (i !== undefined) rows[i][f] = e.target.value;
});
document.addEventListener('change', (e) => {
    const { i, f } = e.target.dataset;
    if (i === undefined) return;
    rows[i][f] = e.target.value;
    if (f === 'status') useOwnSchedule(rows[i]);
    if (f === 'date') {
        // Moved to a date that already has this duty time? Make it that day's next duty time.
        const r = rows[i];
        if (rows.some(o => o !== r && o.date === r.date && o.shift === r.shift)) r.shift = freeShift(r.date, r) ?? r.shift;
        rows.sort(byDateShift);
    }
    render();
});
document.addEventListener('click', (e) => {
    if (e.target.dataset.del !== undefined) { rows.splice(+e.target.dataset.del, 1); render(); }
});

function monthParts() { const [y, m] = $('month').value.split('-').map(Number); return { y, m, days: new Date(y, m, 0).getDate() }; }

$('fill-weekdays').onclick = () => {
    if (!Object.keys(WEEK).length) {
        return alert('You have no duty days in your schedule. Use “+ Add one day” instead, or set your duty days under My schedule.');
    }
    const { y, m, days } = monthParts();
    for (let d = 1; d <= days; d++) {
        const date = `${y}-${pad(m)}-${pad(d)}`;
        if (timesOf(date).length && !rowsOn(date).some(r => NO_TIME.includes(r.status))) missingRowsFor(date).forEach(upsert);
    }
    render();
};
$('add-row').onclick = () => {
    const { y, m, days } = monthParts();
    const last = rows.length ? rows[rows.length - 1].date : null;
    let d = 1;
    if (last && last.startsWith(`${y}-${pad(m)}`)) d = Math.min(days, +last.slice(8) + 1);
    let date = `${y}-${pad(m)}-${pad(d)}`;
    if (rows.some(r => r.date === date)) date = `${y}-${pad(m)}-${pad(days)}`;
    addDay(date);
};
$('month').addEventListener('change', () => { $('add-date').value = ''; renderAddBar(); });
$('clear-rows').onclick = () => { if (!rows.length || confirm('Remove all rows from this form?')) { rows = []; render(); } };

/* ---------- Scanning (OCR) ---------- */

/** Reads "8:05", "08.05", "1:10 pm", "7;58a" → minutes after midnight. */
function parseTimes(text) {
    const out = [];
    const re = /(\d{1,2})\s*[:.;]\s*(\d{2})\s*([ap])?\.?\s*m?\.?/gi;
    let m;
    while ((m = re.exec(text))) {
        let h = +m[1]; const min = +m[2]; const ap = (m[3] || '').toLowerCase();
        if (h > 23 || min > 59) continue;
        if (ap === 'p' && h < 12) h += 12;
        else if (ap === 'a' && h === 12) h = 0;
        else if (!ap && h >= 1 && h <= 6) h += 12; // DTRs rarely start before 7am, so 1:00–6:59 means PM
        out.push(h * 60 + min);
    }
    return out;
}

/**
 * Turns OCR text into DTR rows. Each useful line starts with the day of the month
 * (or mm/dd) followed by the times; the first time is "in", the last is "out"
 * (works for both 2-column and AM/PM 4-column DTR forms).
 */
function parseDtrText(text) {
    const { y, m, days } = monthParts();
    const found = {}; // date → rows read for that date
    for (const raw of text.split(/\r?\n/)) {
        const line = raw.replace(/[|\[\]_{}]/g, ' ').replace(/[Oo](?=\d)|(?<=\d)[Oo]/g, '0').trim();
        let match = /^(\d{1,2})[\/-](\d{1,2})\b(.*)$/.exec(line) || /^(\d{1,2})\b(.*)$/.exec(line);
        if (!match) continue;
        const day = match.length === 4 ? +match[2] : +match[1];
        const rest = match.length === 4 ? match[3] : match[2];
        if (day < 1 || day > days) continue;

        const lower = rest.toLowerCase();
        const times = parseTimes(rest);
        let status = 'regular';
        if (/absent|\babs\b/.test(lower)) status = 'absent';
        else if (/holiday|no duty|suspend/.test(lower) && times.length === 0) status = 'holiday';
        else if (/swap/.test(lower)) status = 'swap';
        else if (/change|chg|c\/s/.test(lower)) status = 'change_sched';
        if (status === 'regular' && times.length === 0) continue; // blank / weekend line

        const date = `${y}-${pad(m)}-${pad(day)}`;
        const pairsOnLine = [];
        if (NO_TIME.includes(status)) {
            pairsOnLine.push(['', '']);
        } else if (times.length >= 4 && timesOf(date).length >= 2) {
            // AM/PM sheet and two duty times that day: 4 times = two duties (in, out, in, out).
            for (let k = 0; k + 1 < times.length && pairsOnLine.length < MAX_SHIFTS; k += 2) pairsOnLine.push([fmt(times[k]), fmt(times[k + 1])]);
        } else {
            pairsOnLine.push([times.length ? fmt(times[0]) : '', times.length > 1 ? fmt(times[times.length - 1]) : '']);
        }
        for (const [tin, tout] of pairsOnLine) {
            const row = newRow(date, { status, time_in: tin, time_out: tout, remarks: 'from scan' });
            (found[date] ??= []).push(row);
        }
    }
    return Object.entries(found).flatMap(([date, list]) => assignShifts(date, list));
}

/**
 * Phone photos are often 3–8 MB. Shrink to at most 2000 px on the long side as a JPEG
 * (usually under 1 MB): still sharp enough to read, and saves space on the server.
 */
async function shrinkImage(file, maxSide = 2000, quality = 0.82) {
    try {
        const img = await createImageBitmap(file);
        const scale = Math.min(1, maxSide / Math.max(img.width, img.height));
        if (scale === 1 && file.size <= 1.5 * 1024 * 1024) return file;
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(img.width * scale);
        canvas.height = Math.round(img.height * scale);
        canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise(r => canvas.toBlob(r, 'image/jpeg', quality));
        if (!blob || blob.size >= file.size) return file;
        return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
    } catch {
        return file; // unusual format: upload as is
    }
}
const kb = (n) => n > 1024 * 1024 ? (n / 1024 / 1024).toFixed(1) + ' MB' : Math.round(n / 1024) + ' KB';

$('scan').addEventListener('change', async (e) => {
    let file = e.target.files[0];
    if (!file) return;

    const original = file;
    file = await shrinkImage(file);
    if (file !== original) {
        const dt = new DataTransfer(); dt.items.add(file);
        e.target.files = dt.files; // the smaller photo is what gets uploaded
    }
    $('scan-name').textContent = file === original
        ? `${file.name} (${kb(file.size)})`
        : `${file.name} (${kb(original.size)} → ${kb(file.size)})`;
    $('scan-preview').src = URL.createObjectURL(file);
    $('scan-preview').classList.remove('d-none');
    $('ocr-progress').classList.remove('d-none');
    $('ocr-raw-wrap').classList.add('d-none');

    if (AI_READER) {
        const done = await aiRead(file);
        if (done) return;
    }
    await ocrRead(file);
});

/* AI reader (server → Google Gemini): reads handwriting. Returns false to fall back to the basic reader. */
async function aiRead(file) {
    $('ocr-bar').style.width = '100%';
    $('ocr-status').innerHTML = '<span class="spinner-border spinner-border-sm text-ust me-1"></span> Reading your handwriting with AI… this can take up to a minute.';
    try {
        const body = new FormData();
        body.append('image', file);
        const res = await fetch(@json(route('entries.read')), {
            method: 'POST', body,
            headers: { 'X-CSRF-TOKEN': document.querySelector('input[name=_token]').value, 'Accept': 'application/json' },
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            if (data.fallback) return false;
            $('ocr-status').textContent = (data.message || 'The AI reader could not read this photo.') + ' Trying the basic reader…';
            return false;
        }

        // Use the month written on the sheet if the AI saw one.
        if (data.month && data.year) $('month').value = `${data.year}-${pad(data.month)}`;
        const { y, m, days } = monthParts();
        const byDate = {};
        for (const r of data.rows || []) {
            if (r.day < 1 || r.day > days) continue;
            const date = `${y}-${pad(m)}-${pad(r.day)}`;
            const note = /swap/i.test(r.note) ? 'swap' : /change|c\/s/i.test(r.note) ? 'change_sched' : 'regular';
            const status = r.kind === 'worked' ? note : r.kind;
            const row = newRow(date, { status });
            if (r.kind === 'worked') {
                const tin = parseTimes(r.time_in)[0], tout = parseTimes(r.time_out)[0];
                row.time_in = tin !== undefined ? fmt(tin) : '';
                row.time_out = tout !== undefined ? fmt(tout) : '';
            }
            row.remarks = r.note ? `${r.note} (from scan)` : 'from scan';
            (byDate[date] ??= []).push(row);
        }
        // Two rows on one date (e.g. 8–10am and 4–6pm) become that day's 1st and 2nd duty.
        const found = Object.entries(byDate).flatMap(([date, list]) => assignShifts(date, list));
        found.forEach(upsert);
        render();
        const dayCount = Object.keys(byDate).length;
        $('ocr-status').textContent = found.length
            ? `Found ${dayCount} day(s)${found.length > dayCount ? ` (${found.length} duty times)` : ''}. Please check each one against your sheet before saving, especially unclear handwriting.`
            : 'No filled-in days were found in this photo. Try a clearer photo, or type the days below.';
        return true;
    } catch (err) {
        console.error(err);
        return false;
    }
}

/* Basic reader (in the browser, free, works offline-ish): good for printed text only. */

/** Loads the free in-browser reader (Tesseract, a few MB) only when it is actually needed. */
let tesseractLoading = null;
function loadTesseract() {
    if (window.Tesseract) return Promise.resolve();
    return tesseractLoading ??= new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
        s.integrity = 'sha384-GJqSu7vueQ9qN0E9yLPb3Wtpd7OrgK8KmYzC8T1IysG1bcvxvIO4qtYR/D3A991F';
        s.crossOrigin = 'anonymous';
        s.onload = resolve;
        s.onerror = () => { tesseractLoading = null; reject(new Error('Could not load the reader')); };
        document.head.appendChild(s);
    });
}
async function ocrRead(file) {
    $('ocr-status').textContent = 'Loading reader…';
    $('ocr-bar').style.width = '0%';
    try {
        await loadTesseract();
        const { data } = await Tesseract.recognize(file, 'eng', {
            logger: (msg) => {
                if (msg.status === 'recognizing text') {
                    $('ocr-bar').style.width = Math.round(msg.progress * 100) + '%';
                    $('ocr-status').textContent = `Reading text… ${Math.round(msg.progress * 100)}%`;
                }
            },
        });
        $('ocr-raw').textContent = data.text;
        $('ocr-raw-wrap').classList.remove('d-none');
        const parsed = parseDtrText(data.text);
        parsed.forEach(upsert);
        render();
        $('ocr-bar').style.width = '100%';
        $('ocr-status').textContent = parsed.length
            ? `Found ${new Set(parsed.map(r => r.date)).size} day(s). Please check the times below before saving — scans are not always perfect.`
            : 'Could not find day rows in this image. Try a clearer photo, or type the days manually below.';
    } catch (err) {
        console.error(err);
        $('ocr-status').textContent = 'Scanning failed (are you online?). You can still type your days below; the image will still be saved.';
    }
}

$('dtr-form').addEventListener('submit', (e) => {
    if (!rows.length) { e.preventDefault(); alert('Add at least one day before saving.'); }
});

if (rows.length) { $('month').value = rows[0].date.slice(0, 7); }
render();
</script>
@endpush

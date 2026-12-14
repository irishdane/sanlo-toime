@extends('layouts.app')
@section('title', 'Add DTR · Scholar DTR')

@push('head')
    {{-- Free in-browser OCR used to read photos/scans of the DTR --}}
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js" integrity="sha384-GJqSu7vueQ9qN0E9yLPb3Wtpd7OrgK8KmYzC8T1IysG1bcvxvIO4qtYR/D3A991F" crossorigin="anonymous"></script>
    <style>
        .day-card { border-left: 4px solid #e9ecef; }
        .day-card.flash { animation: day-flash 1.8s ease-out; }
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
                        @forelse ($user->dutySchedules as $d)
                            <div class="d-flex justify-content-between"><span>{{ \App\Models\DutySchedule::DAYS[$d->day] }}</span><span>{{ $d->time_in }} – {{ $d->time_out }}</span></div>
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
// Weekly duty schedule: { "1": {in, out}, … } with 1 = Monday … 7 = Sunday; missing day = no duty.
const WEEK = @json((object) $user->scheduleMap());
const isoDay = (date) => new Date(date + "T00:00").getDay() || 7;
const schedOf = (date) => WEEK[isoDay(date)] || null;
let rows = @json(array_values(old('rows', [])));

const $ = (id) => document.getElementById(id);
const toMin = (t) => { const m = /^(\d{1,2}):(\d{2})/.exec(t || ''); return m ? (+m[1]) * 60 + (+m[2]) : null; };
const pad = (n) => String(n).padStart(2, '0');
const fmt = (min) => `${pad(Math.floor(min / 60))}:${pad(min % 60)}`;
const NO_TIME = ['absent', 'holiday']; // days with no times on purpose
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function newRow(date, extra = {}) {
    return { date, status: 'regular', sched_in: schedOf(date)?.in ?? "", sched_out: schedOf(date)?.out ?? "", time_in: '', time_out: '', late_minutes: '', remarks: '', ...extra };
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
    const s = schedOf(r.date);
    if (['swap', 'change_sched'].includes(r.status) && s && r.sched_in === s.in && r.sched_out === s.out) {
        r.sched_in = ''; r.sched_out = '';
    } else if (r.status === 'regular' && s && !r.sched_in && !r.sched_out) {
        r.sched_in = s.in; r.sched_out = s.out;
    }
}

function upsert(row) {
    const i = rows.findIndex(r => r.date === row.date);
    if (i >= 0) rows[i] = { ...rows[i], ...row }; else rows.push(row);
    rows.sort((a, b) => a.date.localeCompare(b.date));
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

        return `<div class="card day-card ${absent ? 'is-' + r.status : late > 0 ? 'is-late' : ''}" data-date="${esc(r.date)}">
            <div class="card-body py-2 px-3">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label">${day}${future}</label>${inp('date', 'date')}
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
                    <div class="col-6 col-md-3">
                        <label class="form-label">Remarks</label>${inp('remarks', 'text', false, '', 'placeholder="optional"')}
                    </div>
                    <div class="col-2 col-md-1 text-end">
                        <button type="button" data-del="${i}" class="btn btn-sm btn-light border text-danger" title="Remove this day"><i class="bi bi-trash" data-del="${i}"></i></button>
                    </div>
                </div>
            </div>
        </div>`;
    }).join('');

    $('empty').classList.toggle('d-none', rows.length > 0);
    $('row-count').textContent = rows.length ? `(${rows.length} day${rows.length > 1 ? 's' : ''})` : '';

    const present = rows.filter(r => !NO_TIME.includes(r.status));
    const holidays = rows.filter(r => r.status === 'holiday').length;
    const lateRows = present.filter(r => lateOf(r) > 0);
    const lateMin = lateRows.reduce((s, r) => s + lateOf(r), 0);
    $('live-summary').innerHTML = rows.length
        ? `<span class="badge rounded-pill badge-regular">Present ${present.length}</span>
           <span class="badge rounded-pill badge-absent">Absent ${rows.length - present.length - holidays}</span>
           ${holidays ? `<span class="badge rounded-pill badge-holiday">Holiday ${holidays}</span>` : ''}
           <span class="badge rounded-pill" style="background:#FFE8D9;color:#D9480F">Late ${lateRows.length} day(s) · ${lateMin} min</span>`
        : '';

    renderAddBar();
}

/* ---------- Adding a day by hand ---------- */

const TODAY = @json(now()->toDateString());

/** Duty days of the chosen month, up to today, that have no row yet. */
function missingDutyDays() {
    const { y, m, days } = monthParts();
    const out = [];
    for (let d = 1; d <= days; d++) {
        const date = `${y}-${pad(m)}-${pad(d)}`;
        if (date > TODAY) break;
        if (schedOf(date) && !rows.some(r => r.date === date)) out.push(date);
    }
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
               ${missing.map(d => `<button type="button" class="chip" data-add="${d}" title="Add ${label(d)}"><i class="bi bi-plus"></i>${label(d)}</button>`).join('')}`
            : `<span class="text-success"><i class="bi bi-check-circle-fill"></i> Every duty day up to today has a row.</span>`;
}

/** Adds the date (or jumps to it if it's already listed), then highlights that day. */
function addDay(date) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(date || '')) { $('add-date').focus(); return; }
    if (!rows.some(r => r.date === date)) {
        upsert(newRow(date));
        render();
    }
    const card = document.querySelector(`.day-card[data-date="${date}"]`);
    if (card) {
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        card.classList.remove('flash'); void card.offsetWidth; card.classList.add('flash');
        card.querySelector('[data-f="time_in"]:not([disabled])')?.focus({ preventScroll: true });
    }
}

$('add-date-btn').onclick = () => addDay($('add-date').value);
$('add-date').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); addDay($('add-date').value); } });
document.addEventListener('click', (e) => {
    const chip = e.target.closest('[data-add]');
    if (chip) addDay(chip.dataset.add);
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
    if (f === 'date') rows.sort((a, b) => a.date.localeCompare(b.date));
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
        if (schedOf(date) && !rows.some(r => r.date === date)) upsert(newRow(date));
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
    const found = [];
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
        const row = newRow(date, { status });
        useOwnSchedule(row);
        if (!NO_TIME.includes(status)) {
            row.time_in = times.length ? fmt(times[0]) : '';
            row.time_out = times.length > 1 ? fmt(times[times.length - 1]) : '';
        }
        row.remarks = 'from scan';
        found.push(row);
    }
    return found;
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
        let count = 0;
        for (const r of data.rows || []) {
            if (r.day < 1 || r.day > days) continue;
            const date = `${y}-${pad(m)}-${pad(r.day)}`;
            const note = /swap/i.test(r.note) ? 'swap' : /change|c\/s/i.test(r.note) ? 'change_sched' : 'regular';
            const status = r.kind === 'worked' ? note : r.kind;
            const row = newRow(date, { status });
            useOwnSchedule(row);
            if (r.kind === 'worked') {
                const tin = parseTimes(r.time_in)[0], tout = parseTimes(r.time_out)[0];
                row.time_in = tin !== undefined ? fmt(tin) : '';
                row.time_out = tout !== undefined ? fmt(tout) : '';
            }
            row.remarks = r.note ? `${r.note} (from scan)` : 'from scan';
            upsert(row);
            count++;
        }
        render();
        $('ocr-status').textContent = count
            ? `Found ${count} day(s). Please check each one against your sheet before saving, especially unclear handwriting.`
            : 'No filled-in days were found in this photo. Try a clearer photo, or type the days below.';
        return true;
    } catch (err) {
        console.error(err);
        return false;
    }
}

/* Basic reader (in the browser, free, works offline-ish): good for printed text only. */
async function ocrRead(file) {
    $('ocr-status').textContent = 'Loading reader…';
    $('ocr-bar').style.width = '0%';
    try {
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
            ? `Found ${parsed.length} day(s). Please check the times below before saving — scans are not always perfect.`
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

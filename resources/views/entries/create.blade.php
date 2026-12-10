@extends('layouts.app')
@section('title', 'Add DTR · Scholar DTR')

@push('head')
    {{-- Free in-browser OCR used to read photos/scans of the DTR --}}
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js"></script>
@endpush

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div>
        <h1 class="text-2xl font-bold">Add DTR</h1>
        <p class="text-sm text-slate-500">Type your days, or scan a photo of your DTR and check what was read. Days you already saved get updated.</p>
    </div>
</div>

<form id="dtr-form" method="POST" action="{{ route('entries.store') }}" enctype="multipart/form-data">
    @csrf

    <div class="grid lg:grid-cols-3 gap-4 mb-4">
        {{-- Step 1: month + manual helpers --}}
        <section class="bg-white rounded-xl border border-slate-200 p-4">
            <h2 class="font-semibold mb-2">1 · Choose the month</h2>
            <input type="month" id="month" value="{{ now()->format('Y-m') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 mb-3">
            <div class="flex flex-wrap gap-2">
                <button type="button" id="fill-weekdays" class="rounded-lg bg-brand-50 text-brand-700 border border-brand-100 px-3 py-1.5 text-sm font-medium hover:bg-brand-100">Fill my duty days</button>
                <button type="button" id="add-row" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm hover:bg-slate-50">+ Add one day</button>
                <button type="button" id="clear-rows" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-rose-600 hover:bg-rose-50">Clear</button>
            </div>
            <div class="text-xs text-slate-500 mt-3">
                <div class="flex justify-between"><span class="font-medium text-slate-600">My duty schedule</span><a class="text-brand-600" href="{{ route('schedule.edit') }}">change</a></div>
                @forelse ($user->dutySchedules as $d)
                    <div>{{ substr(\App\Models\DutySchedule::DAYS[$d->day], 0, 3) }} · {{ $d->time_in }}–{{ $d->time_out }}</div>
                @empty
                    <div>No duty days set — rows start without a schedule.</div>
                @endforelse
            </div>
        </section>

        {{-- Step 2: scan --}}
        <section class="bg-white rounded-xl border border-slate-200 p-4 lg:col-span-2">
            <h2 class="font-semibold mb-2">2 · Scan your DTR <span class="text-slate-400 font-normal text-sm">(optional)</span></h2>
            <div class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1">
                    <input type="file" name="scan" id="scan" accept="image/*" capture="environment"
                           class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:text-white file:px-3 file:py-2 file:font-medium">
                    <p class="text-xs text-slate-500 mt-2">Tips: take the photo straight on, good lighting, whole sheet in frame. Each line should start with the day number (1–31) followed by the times. The scan is saved with your record.</p>
                    <div id="ocr-progress" class="hidden mt-3">
                        <div class="h-2 bg-slate-100 rounded"><div id="ocr-bar" class="h-2 bg-brand-500 rounded transition-all" style="width:0%"></div></div>
                        <p id="ocr-status" class="text-xs text-slate-500 mt-1">Reading…</p>
                    </div>
                    <details id="ocr-raw-wrap" class="hidden mt-3 text-xs">
                        <summary class="cursor-pointer text-slate-500">Show text read from the image</summary>
                        <pre id="ocr-raw" class="mt-2 bg-slate-50 p-2 rounded max-h-48 overflow-auto whitespace-pre-wrap"></pre>
                    </details>
                </div>
                <img id="scan-preview" class="hidden sm:w-48 max-h-64 object-contain rounded border border-slate-200" alt="DTR preview">
            </div>
        </section>
    </div>

    {{-- Step 3: review --}}
    <section class="bg-white rounded-xl border border-slate-200">
        <div class="flex flex-wrap items-center justify-between gap-2 p-4 border-b border-slate-100">
            <h2 class="font-semibold">3 · Review &amp; save <span id="row-count" class="text-slate-400 font-normal text-sm"></span></h2>
            <div id="live-summary" class="text-sm text-slate-600"></div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                    <tr>
                        <th class="text-left p-2">Date</th>
                        <th class="text-left p-2">Status</th>
                        <th class="text-left p-2">Sched in</th>
                        <th class="text-left p-2">Sched out</th>
                        <th class="text-left p-2">Time in</th>
                        <th class="text-left p-2">Time out</th>
                        <th class="text-left p-2">Late (min)</th>
                        <th class="text-left p-2">Remarks</th>
                        <th class="p-2"></th>
                    </tr>
                </thead>
                <tbody id="rows"></tbody>
            </table>
        </div>
        <p class="px-4 pt-2 text-xs text-slate-500">For <b>swapped</b> or <b>changed</b> days, enter that day’s schedule (yellow boxes) so late minutes are counted correctly. If you have no time in, you can type the late minutes directly.</p>
        <p id="empty" class="p-6 text-center text-slate-400 text-sm">No days yet — click “Fill my duty days”, “Add one day”, or scan your DTR.</p>
        <div class="p-4 border-t border-slate-100 flex justify-end">
            <button class="rounded-lg bg-brand-600 hover:bg-brand-700 text-white px-5 py-2 font-semibold">Save DTR</button>
        </div>
    </section>
</form>
@endsection

@push('scripts')
<script>
const STATUSES = @json($statuses);
// Weekly duty schedule: { "1": {in, out}, … } with 1 = Monday … 7 = Sunday; missing day = no duty.
const WEEK = @json((object) $user->scheduleMap());
const isoDay = (date) => new Date(date + "T00:00").getDay() || 7;
const schedOf = (date) => WEEK[isoDay(date)] || null;
let rows = @json(array_values(old('rows', [])));

const $ = (id) => document.getElementById(id);
const toMin = (t) => { const m = /^(\d{1,2}):(\d{2})/.exec(t || ''); return m ? (+m[1]) * 60 + (+m[2]) : null; };
const pad = (n) => String(n).padStart(2, '0');
const fmt = (min) => `${pad(Math.floor(min / 60))}:${pad(min % 60)}`;
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function newRow(date, extra = {}) {
    return { date, status: 'regular', sched_in: schedOf(date)?.in ?? "", sched_out: schedOf(date)?.out ?? "", time_in: '', time_out: '', late_minutes: '', remarks: '', ...extra };
}

/** Same rule as the server: late = time in − scheduled in (never negative). */
function lateOf(r) {
    if (r.status === 'absent') return 0;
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
        const absent = r.status === 'absent';
        const computed = toMin(r.sched_in) !== null && toMin(r.time_in) !== null;
        const late = lateOf(r);
        const day = new Date(r.date + 'T00:00').toLocaleDateString('en', { weekday: 'short' });
        const opt = Object.entries(STATUSES).map(([k, v]) => `<option value="${k}" ${k === r.status ? 'selected' : ''}>${v}</option>`).join('');
        const inp = (f, type = 'time', dis = false, cls = '') =>
            `<input type="${type}" name="rows[${i}][${f}]" value="${esc(r[f])}" data-i="${i}" data-f="${f}" ${dis ? 'disabled' : ''}
                class="rounded border border-slate-300 px-2 py-1 ${cls} disabled:bg-slate-100 disabled:text-slate-400">`;
        return `<tr class="border-t border-slate-100 ${absent ? 'bg-rose-50/60' : late > 0 ? 'bg-amber-50/60' : ''}">
            <td class="p-2 whitespace-nowrap">${inp('date', 'date')} <span class="text-xs text-slate-400">${day}</span></td>
            <td class="p-2"><select name="rows[${i}][status]" data-i="${i}" data-f="status" class="rounded border border-slate-300 px-2 py-1">${opt}</select></td>
            <td class="p-2">${inp('sched_in', 'time', absent, !absent && !r.sched_in ? 'border-amber-400 bg-amber-50' : '')}</td>
            <td class="p-2">${inp('sched_out', 'time', absent, !absent && !r.sched_out ? 'border-amber-400 bg-amber-50' : '')}</td>
            <td class="p-2">${inp('time_in', 'time', absent)}</td>
            <td class="p-2">${inp('time_out', 'time', absent)}</td>
            <td class="p-2 whitespace-nowrap">${computed || absent
                ? `<input type="hidden" name="rows[${i}][late_minutes]" value=""><span class="font-semibold ${late ? 'text-amber-600' : 'text-emerald-600'}">${absent ? '—' : late ? late + ' min' : 'On time'}</span>`
                : inp('late_minutes', 'number', false, 'w-20')}</td>
            <td class="p-2">${inp('remarks', 'text', false, 'w-40')}</td>
            <td class="p-2"><button type="button" data-del="${i}" class="text-slate-400 hover:text-rose-600" title="Remove">✕</button></td>
        </tr>`;
    }).join('');

    $('empty').classList.toggle('hidden', rows.length > 0);
    $('row-count').textContent = rows.length ? `(${rows.length} day${rows.length > 1 ? 's' : ''})` : '';

    const present = rows.filter(r => r.status !== 'absent');
    const lateRows = present.filter(r => lateOf(r) > 0);
    const lateMin = lateRows.reduce((s, r) => s + lateOf(r), 0);
    $('live-summary').innerHTML = rows.length
        ? `Present <b>${present.length}</b> · Absent <b>${rows.length - present.length}</b> · Late <b>${lateRows.length}</b> day(s), <b>${lateMin}</b> min`
        : '';
}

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
    upsert(newRow(date));
    render();
};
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
        else if (/swap/.test(lower)) status = 'swap';
        else if (/change|chg|c\/s/.test(lower)) status = 'change_sched';
        if (status === 'regular' && times.length === 0) continue; // blank / weekend line

        const date = `${y}-${pad(m)}-${pad(day)}`;
        const row = newRow(date, { status });
        useOwnSchedule(row);
        if (status !== 'absent') {
            row.time_in = times.length ? fmt(times[0]) : '';
            row.time_out = times.length > 1 ? fmt(times[times.length - 1]) : '';
        }
        row.remarks = 'from scan';
        found.push(row);
    }
    return found;
}

$('scan').addEventListener('change', async (e) => {
    const file = e.target.files[0];
    if (!file) return;
    $('scan-preview').src = URL.createObjectURL(file);
    $('scan-preview').classList.remove('hidden');
    $('ocr-progress').classList.remove('hidden');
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
        $('ocr-raw-wrap').classList.remove('hidden');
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
});

$('dtr-form').addEventListener('submit', (e) => {
    if (!rows.length) { e.preventDefault(); alert('Add at least one day before saving.'); }
});

if (rows.length) { $('month').value = rows[0].date.slice(0, 7); }
render();
</script>
@endpush

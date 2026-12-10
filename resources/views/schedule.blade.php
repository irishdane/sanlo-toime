@extends('layouts.app')
@section('title', 'My schedule · Scholar DTR')

@section('content')
<div class="max-w-2xl">
    <h1 class="text-2xl font-bold">{{ $firstTime ? 'Set up your duty schedule' : 'My weekly duty schedule' }}</h1>
    <p class="text-sm text-slate-500 mb-5">
        Tick the days you have duty and enter your time in and out for each. Your late and undertime minutes are counted against this.
        If you have no duty, just leave every day unticked.
    </p>

    <form method="POST" action="{{ route('schedule.update') }}" class="bg-white rounded-xl border border-slate-200">
        @csrf @method('PUT')

        <div class="p-4 border-b border-slate-100 flex flex-wrap gap-2 text-sm">
            <span class="text-slate-500 self-center mr-1">Quick fill:</span>
            <button type="button" data-preset="1,2,3,4,5" class="preset rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50">Mon – Fri</button>
            <button type="button" data-preset="1,2,3,4,5,6" class="preset rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50">Mon – Sat</button>
            <button type="button" data-preset="1,2,3,4,5,6,7" class="preset rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50">Every day</button>
            <button type="button" data-preset="" class="preset rounded-lg border border-slate-300 px-3 py-1.5 hover:bg-slate-50 text-rose-600">No duty</button>
            <button type="button" id="copy-first" class="rounded-lg bg-brand-50 text-brand-700 border border-brand-100 px-3 py-1.5 font-medium hover:bg-brand-100">Same time for all duty days</button>
        </div>

        <div class="divide-y divide-slate-100">
            @foreach ($days as $num => $name)
                @php
                    $old = old("days.$num");
                    $isDuty = $old !== null ? ! empty($old['duty']) : isset($schedule[$num]);
                    $in = $old['time_in'] ?? ($schedule[$num]['in'] ?? '');
                    $out = $old['time_out'] ?? ($schedule[$num]['out'] ?? '');
                @endphp
                <div class="day-row flex flex-wrap items-center gap-3 px-4 py-3" data-day="{{ $num }}">
                    <label class="flex items-center gap-3 w-40 cursor-pointer">
                        <input type="hidden" name="days[{{ $num }}][duty]" value="0">
                        <input type="checkbox" name="days[{{ $num }}][duty]" value="1" class="duty h-5 w-5 accent-brand-600" @checked($isDuty)>
                        <span class="font-medium">{{ $name }}</span>
                    </label>
                    <div class="times flex items-center gap-2">
                        <input type="time" name="days[{{ $num }}][time_in]" value="{{ $in }}" class="t-in rounded-lg border border-slate-300 px-2 py-1.5 disabled:bg-slate-100 disabled:text-slate-400">
                        <span class="text-slate-400">to</span>
                        <input type="time" name="days[{{ $num }}][time_out]" value="{{ $out }}" class="t-out rounded-lg border border-slate-300 px-2 py-1.5 disabled:bg-slate-100 disabled:text-slate-400">
                    </div>
                    <span class="hours text-xs text-slate-500 ml-auto"></span>
                </div>
            @endforeach
        </div>

        <div class="p-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <span id="total" class="text-sm text-slate-600"></span>
            <button class="rounded-lg bg-brand-600 hover:bg-brand-700 text-white px-5 py-2 font-semibold">
                {{ $firstTime ? 'Save and continue' : 'Save schedule' }}
            </button>
        </div>
    </form>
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
        r.classList.toggle('opacity-60', !p.duty.checked);
        const a = toMin(p.tin.value), b = toMin(p.tout.value);
        if (!p.duty.checked) { p.hours.textContent = 'No duty'; continue; }
        days++;
        if (a !== null && b !== null && b > a) { p.hours.textContent = hm(b - a); total += b - a; }
        else p.hours.innerHTML = '<span class="text-rose-600">check times</span>';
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

@extends('layouts.app')
@section('title', 'Summary · Scholar DTR')

@php
    use App\Support\DtrSummary;
    $s = $summary;
    $label = $month === 'all' ? 'All records' : \Illuminate\Support\Carbon::createFromFormat('Y-m', $month)->format('F Y');
    $card = fn ($title, $value, $sub = null, $tone = 'slate') => compact('title', 'value', 'sub', 'tone');
    $cards = [
        $card('Days present', $s['present'], 'out of '.$s['total_days'].' recorded', 'brand'),
        $card('Regular schedule', $s['regular'], $s['regular_on_time'].' on time', 'emerald'),
        $card('Swapped', $s['swap'], 'days', 'violet'),
        $card('Change of schedule', $s['change_sched'], 'days', 'sky'),
        $card('Absent', $s['absent'], 'days', 'rose'),
        $card('Late', $s['late_days'].' day'.($s['late_days'] == 1 ? '' : 's'), $s['late_minutes'].' min total ('.DtrSummary::hm($s['late_minutes']).')', 'amber'),
        $card('Undertime', $s['undertime_minutes'].' min', DtrSummary::hm($s['undertime_minutes']), 'orange'),
        $card('Hours rendered', DtrSummary::hm($s['minutes_rendered']), 'time in → time out', 'slate'),
    ];
    $tones = [
        'brand' => 'text-brand-700', 'emerald' => 'text-emerald-600', 'violet' => 'text-violet-600', 'sky' => 'text-sky-600',
        'rose' => 'text-rose-600', 'amber' => 'text-amber-600', 'orange' => 'text-orange-600', 'slate' => 'text-slate-700',
    ];
    $badge = [
        'regular' => 'bg-emerald-50 text-emerald-700', 'swap' => 'bg-violet-50 text-violet-700',
        'change_sched' => 'bg-sky-50 text-sky-700', 'absent' => 'bg-rose-50 text-rose-700',
    ];
@endphp

@section('content')
<div class="flex flex-wrap items-end justify-between gap-3 mb-5">
    <div>
        <h1 class="text-2xl font-bold">DTR summary</h1>
        <p class="text-sm text-slate-500">{{ auth()->user()->name }}@if(auth()->user()->student_no) · {{ auth()->user()->student_no }}@endif · {{ $label }}</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
            <input type="month" name="month" value="{{ $month === 'all' ? now()->format('Y-m') : $month }}" onchange="this.form.submit()"
                   class="rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
        </form>
        <a href="{{ route('dashboard', ['month' => 'all']) }}" class="rounded-lg border px-3 py-2 text-sm {{ $month === 'all' ? 'bg-brand-600 text-white border-brand-600' : 'bg-white border-slate-300' }}">All time</a>
        <button onclick="window.print()" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm print:hidden">Print</button>
        <a href="{{ route('entries.create') }}" class="rounded-lg bg-brand-600 hover:bg-brand-700 text-white px-4 py-2 text-sm font-semibold print:hidden">+ Add / scan DTR</a>
    </div>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
    @foreach ($cards as $c)
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <div class="text-xs uppercase tracking-wide text-slate-500">{{ $c['title'] }}</div>
            <div class="text-2xl font-bold mt-1 {{ $tones[$c['tone']] }}">{{ $c['value'] }}</div>
            @if ($c['sub'])<div class="text-xs text-slate-500 mt-0.5">{{ $c['sub'] }}</div>@endif
        </div>
    @endforeach
</div>

<section class="bg-white rounded-xl border border-slate-200 mb-6">
    <div class="p-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="font-semibold">Daily record</h2>
        <span class="text-xs text-slate-500">{{ $entries->count() }} day(s)</span>
    </div>
    @if ($entries->isEmpty())
        <p class="p-8 text-center text-slate-400 text-sm">No DTR entries for {{ $label }} yet. <a href="{{ route('entries.create') }}" class="text-brand-600 font-semibold">Add or scan your DTR</a>.</p>
    @else
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                <tr>
                    <th class="text-left p-3">Date</th>
                    <th class="text-left p-3">Status</th>
                    <th class="text-left p-3">Schedule</th>
                    <th class="text-left p-3">Time in</th>
                    <th class="text-left p-3">Time out</th>
                    <th class="text-right p-3">Late</th>
                    <th class="text-right p-3">Undertime</th>
                    <th class="text-left p-3">Remarks</th>
                    <th class="p-3 print:hidden"></th>
                </tr>
            </thead>
            <tbody>
            @foreach ($entries as $e)
                <tr class="border-t border-slate-100 {{ $e->late_minutes > 0 ? 'bg-amber-50/50' : '' }}">
                    <td class="p-3 whitespace-nowrap">{{ $e->dateCarbon()->format('D, M j') }}</td>
                    <td class="p-3"><span class="inline-block rounded-full px-2 py-0.5 text-xs font-medium {{ $badge[$e->status] ?? '' }}">{{ $e->statusLabel() }}</span></td>
                    <td class="p-3 text-slate-500 whitespace-nowrap">{{ $e->sched_in && $e->sched_out ? $e->sched_in.'–'.$e->sched_out : '—' }}</td>
                    <td class="p-3">{{ $e->time_in ?? '—' }}</td>
                    <td class="p-3">{{ $e->time_out ?? '—' }}</td>
                    <td class="p-3 text-right font-semibold {{ $e->late_minutes ? 'text-amber-600' : 'text-slate-300' }}">{{ $e->late_minutes ? $e->late_minutes.' min' : '—' }}</td>
                    <td class="p-3 text-right {{ $e->undertime_minutes ? 'text-orange-600' : 'text-slate-300' }}">{{ $e->undertime_minutes ? $e->undertime_minutes.' min' : '—' }}</td>
                    <td class="p-3 text-slate-500">
                        {{ $e->remarks }}
                        @if ($e->dtr_upload_id)<a href="{{ route('uploads.show', $e->dtr_upload_id) }}" target="_blank" class="text-brand-600 text-xs ml-1">scan</a>@endif
                    </td>
                    <td class="p-3 whitespace-nowrap text-right print:hidden">
                        <a href="{{ route('entries.edit', $e) }}" class="text-brand-600 text-xs font-medium">Edit</a>
                        <form method="POST" action="{{ route('entries.destroy', $e) }}" class="inline" onsubmit="return confirm('Delete this day?')">@csrf @method('DELETE')
                            <button class="text-rose-600 text-xs font-medium ml-2">Delete</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
            <tfoot class="bg-slate-50 font-semibold border-t border-slate-200">
                <tr>
                    <td class="p-3" colspan="5">Total</td>
                    <td class="p-3 text-right text-amber-600">{{ $s['late_minutes'] }} min</td>
                    <td class="p-3 text-right text-orange-600">{{ $s['undertime_minutes'] }} min</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif
</section>

@if ($uploads->isNotEmpty())
<section class="bg-white rounded-xl border border-slate-200 print:hidden">
    <div class="p-4 border-b border-slate-100"><h2 class="font-semibold">Uploaded DTR scans</h2></div>
    <ul class="divide-y divide-slate-100 text-sm">
        @foreach ($uploads as $u)
            <li class="p-3 flex items-center justify-between gap-3">
                <a href="{{ route('uploads.show', $u) }}" target="_blank" class="text-brand-600 truncate">{{ $u->original_name }}</a>
                <span class="text-slate-500 text-xs whitespace-nowrap">{{ $u->entries_count }} day(s) · {{ $u->created_at->format('M j, Y g:i A') }}
                    <form method="POST" action="{{ route('uploads.destroy', $u) }}" class="inline" onsubmit="return confirm('Remove this scanned file? Your saved days stay.')">@csrf @method('DELETE')
                        <button class="text-rose-600 ml-2">Remove</button>
                    </form>
                </span>
            </li>
        @endforeach
    </ul>
</section>
@endif
@endsection

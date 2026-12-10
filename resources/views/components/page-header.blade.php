@props(['icon', 'title', 'subtitle' => null])
{{-- Page title row: gold icon tile, title, subtitle, and optional actions on the right. --}}
<div {{ $attributes->merge(['class' => 'd-flex flex-wrap align-items-center justify-content-between gap-3 mb-4']) }}>
    <div class="section-head">
        <span class="icon-tile"><i class="bi {{ $icon }}"></i></span>
        <div>
            <h1 class="section-title">{{ $title }}</h1>
            @if ($subtitle)<p class="section-sub">{{ $subtitle }}</p>@endif
        </div>
    </div>
    @isset($actions)
        <div class="d-flex flex-wrap align-items-center gap-2 no-print">{{ $actions }}</div>
    @endisset
</div>

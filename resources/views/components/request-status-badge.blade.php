@props(['request'])

@php
    $styles = match ($request->status) {
        'Pending' => 'bg-amber-50 text-amber-800 border-amber-200',
        'Accepted' => 'bg-blue-50 text-blue-800 border-blue-200',
        'In Progress' => 'bg-brand-100 text-brand-800 border-brand-200',
        'Completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
        default => 'bg-slate-100 text-slate-600 border-slate-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full border text-[11px] font-bold {$styles}"]) }}>
    {{ $request->statusLabel() }}
</span>

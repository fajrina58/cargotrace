@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-4 py-1.5 my-auto rounded-full bg-gradient-to-r from-[#087BFA] to-[#009EFF] text-white font-bold text-sm shadow-[0_4px_12px_rgba(8,123,250,0.35)] transition'
            : 'inline-flex items-center px-3.5 py-1.5 my-auto text-sm font-semibold text-slate-300 hover:text-white hover:bg-white/10 rounded-full transition duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>

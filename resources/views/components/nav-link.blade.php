@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-3.5 py-1.5 my-auto rounded-md bg-[#148A9D] text-white font-bold text-sm leading-5 shadow-sm transition'
            : 'inline-flex items-center px-3 py-1.5 my-auto text-sm font-medium leading-5 text-slate-300 hover:text-white hover:bg-white/5 rounded-md transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>

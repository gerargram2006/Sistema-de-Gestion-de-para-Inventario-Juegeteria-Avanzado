@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex w-full items-center gap-3 rounded-lg bg-indigo-50 px-3 py-2.5 text-start text-sm font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-100 focus:outline-none focus:bg-indigo-100 transition duration-150 ease-in-out'
            : 'flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-start text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900 focus:outline-none focus:bg-gray-50 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>

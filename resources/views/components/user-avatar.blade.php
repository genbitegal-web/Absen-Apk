@props([
    'user',
    'size' => 'md',
    'shape' => 'circle',
])

@php
    $sizeClass = match ($size) {
        'sm' => 'w-8 h-8 text-[11px]',
        'lg' => 'w-11 h-11 text-xs',
        'xl' => 'w-14 h-14 text-base',
        default => 'w-9 h-9 text-xs',
    };

    $shapeClass = $shape === 'rounded' ? 'rounded-2xl' : 'rounded-full';
    $avatarUrl = $user?->avatarUrl();
    $initials = $user?->initials() ?? 'GB';
@endphp

@if ($avatarUrl)
    <img src="{{ $avatarUrl }}"
         alt="{{ $user->name }}"
         {{ $attributes->class([$sizeClass, $shapeClass, 'object-cover shrink-0 bg-[#002B5B]']) }}>
@else
    <span {{ $attributes->class([$sizeClass, $shapeClass, 'bg-gradient-to-br from-[#005CA8] via-[#003B73] to-[#00234A] text-white inline-flex items-center justify-center font-display font-bold tracking-tight shrink-0 select-none']) }}>
        {{ $initials }}
    </span>
@endif

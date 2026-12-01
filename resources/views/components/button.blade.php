@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'badge' => null,
])

@php
    $variantClass = match ($variant) {
        'primary' => 'btn-primary',
        'dark' => 'btn-dark',
        'success' => 'btn-success',
        'outline' => 'btn-outline',
        'soft' => 'btn-soft',
        'danger-soft' => 'btn-danger-soft',
        'success-soft' => 'btn-success-soft',
        default => 'btn-primary',
    };

    $sizeClass = match ($size) {
        'xs' => 'btn-xs',
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => 'btn-md',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class(['group btn', $variantClass, $sizeClass]) }}>
        {{ $slot }}
        @if ($badge !== null)
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-white/20 leading-none">{{ $badge }}</span>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['group btn', $variantClass, $sizeClass]) }}>
        {{ $slot }}
        @if ($badge !== null)
            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-white/20 leading-none">{{ $badge }}</span>
        @endif
    </button>
@endif

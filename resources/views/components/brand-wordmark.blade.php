@props([
    'variant' => 'sidebar',
    'subtitle' => null,
])

@if ($variant === 'hero')
    <div {{ $attributes->merge(['class' => 'min-w-0 text-center md:text-left']) }}>
        <div class="inline-flex items-center justify-center md:justify-start gap-1.5 text-[10px] font-mono font-bold uppercase tracking-[0.22em] text-[#FDE68A]/95 mb-1">
            <span class="w-1.5 h-1.5 rounded-full bg-[#F2C94C] shadow-[0_0_8px_rgba(242,201,76,0.9)]"></span>
            <span>Sistem Presensi</span>
        </div>

        <h1 class="flex items-baseline justify-center md:justify-start gap-1.5 leading-none drop-shadow-[0_2px_12px_rgba(0,18,45,0.35)]">
            <span class="font-display font-extrabold text-[29px] md:text-[33px] tracking-[-0.02em] bg-gradient-to-b from-white via-[#F0F7FF] to-[#BAE6FD] bg-clip-text text-transparent">
                GENDIS
            </span>
            <span class="font-editorial italic font-bold text-[25px] md:text-[29px] tracking-[-0.01em] pr-1 bg-gradient-to-r from-[#FEF08A] via-[#F2C94C] to-[#7DD3FC] bg-clip-text text-transparent">
                GenBI
            </span>
        </h1>

        <p class="text-[11.5px] font-medium text-sky-100/90 tracking-wide mt-1.5">
            {{ $subtitle ?? 'Komisariat Wilayah Tegal' }} <span class="text-[#F2C94C]/85 mx-0.5">&bull;</span> Bank Indonesia
        </p>

        <div class="mt-2.5 mx-auto md:mx-0 h-[2px] w-16 rounded-full bg-gradient-to-r from-transparent via-[#F2C94C] to-transparent md:from-[#F2C94C] md:via-[#38BDF8] md:to-transparent"></div>
    </div>
@elseif ($variant === 'mobile')
    <div {{ $attributes->merge(['class' => 'min-w-0']) }}>
        <h1 class="flex items-baseline gap-1 leading-tight truncate">
            <span class="font-display font-extrabold text-[17px] tracking-[-0.02em] bg-gradient-to-b from-white via-[#F0F7FF] to-[#BAE6FD] bg-clip-text text-transparent">
                GENDIS
            </span>
            <span class="font-editorial italic font-bold text-[16px] tracking-[-0.01em] pr-1 bg-gradient-to-r from-[#FEF08A] via-[#F2C94C] to-[#7DD3FC] bg-clip-text text-transparent">
                GenBI
            </span>
            <span class="ml-0.5 font-mono text-[8.5px] font-bold uppercase tracking-[0.14em] px-1.5 py-0.5 rounded bg-white/12 text-[#FDE68A] border border-white/15 self-center">
                Tegal
            </span>
        </h1>
        @if ($subtitle)
            <p class="text-[10.5px] font-medium text-sky-100/90 leading-tight truncate mt-0.5">
                {{ $subtitle }}
            </p>
        @endif
    </div>
@else
    <div {{ $attributes->merge(['class' => 'min-w-0']) }}>
        <div class="flex items-baseline gap-1 leading-tight">
            <span class="font-display font-extrabold text-[18px] tracking-[-0.02em] bg-gradient-to-b from-white via-[#F0F7FF] to-[#BAE6FD] bg-clip-text text-transparent">
                GENDIS
            </span>
            <span class="font-editorial italic font-bold text-[17px] tracking-[-0.01em] pr-1 bg-gradient-to-r from-[#FEF08A] via-[#F2C94C] to-[#7DD3FC] bg-clip-text text-transparent">
                GenBI
            </span>
            <span class="ml-0.5 font-mono text-[8.5px] font-bold uppercase tracking-[0.14em] px-1.5 py-0.5 rounded bg-white/10 text-[#FDE68A] border border-white/15 self-center">
                Tegal
            </span>
        </div>
        <p class="text-[10.5px] font-medium text-sky-200/85 leading-tight tracking-wide truncate mt-0.5">
            {{ $subtitle ?? 'Sistem Presensi Korwil Tegal' }}
        </p>
    </div>
@endif

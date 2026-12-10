{{-- Gelombang pink/maroon dekoratif di tepi halaman publik (gaya kolase). Murni hiasan. --}}
<div {{ $attributes->class('pointer-events-none absolute inset-0 -z-10 overflow-hidden') }} aria-hidden="true">
    <div class="absolute -top-40 -left-40 size-[34rem] rounded-full bg-primary-200/40 blur-3xl"></div>
    <div class="absolute top-[28rem] -right-48 size-[30rem] rounded-full bg-primary-100/70 blur-3xl"></div>
    <svg class="absolute right-0 bottom-0 w-[70rem] max-w-none translate-x-1/4 text-primary-600/10" viewBox="0 0 1200 400" fill="none" preserveAspectRatio="none">
        <path d="M0 360C220 300 360 180 620 200s420 140 580 40v160H0z" fill="currentColor"/>
        <path d="M200 400c180-80 320-170 560-150s320 90 440 10v140z" class="text-maroon-900/10" fill="currentColor"/>
    </svg>
    <svg class="absolute -top-6 -left-24 w-[40rem] max-w-none text-primary-500/10" viewBox="0 0 800 260" fill="none">
        <path d="M0 0h800c-120 60-260 110-420 90S120 160 0 260z" fill="currentColor"/>
    </svg>
</div>


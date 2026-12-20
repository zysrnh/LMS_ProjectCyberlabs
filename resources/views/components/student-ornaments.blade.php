@php
    [$tint, $ink, $symbol] = match (request()->route()->getName()) {
        'student.materials' => ['#dcecff','#4986d4','books'],
        'student.materials.show' => ['#e4f4ef','#2b9a8d','pencil'],
        'ujian.mapel' => ['#ece5fc','#9464d8','clock'],
        'ujian.nilai' => ['#fff0d7','#df9427','trophy'],
        default => ['#e2eeff','#5284ca','camera'],
    };
@endphp
<div aria-hidden="true" class="pointer-events-none absolute inset-0 z-0 overflow-hidden" style="color:{{ $ink }}">
    <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full opacity-60" style="background:{{ $tint }}"></div>
    <div class="absolute -bottom-24 -left-20 h-64 w-64 rounded-full opacity-60" style="background:{{ $tint }}"></div>
    <svg class="absolute right-[12%] top-16 h-14 w-14 opacity-40 animate-float-slow sm:right-[18%] sm:top-10 sm:h-24 sm:w-24" viewBox="0 0 100 100" stroke="currentColor" fill="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
        <g transform="rotate(-12 50 50)">
            @switch($symbol)
                @case('books')
                    <path d="M50 33Q34 21 13 26V70Q34 65 50 77Q66 65 87 70V26Q66 21 50 33V77"/>
                    <path d="M23 39L39 42M23 49L39 52M61 42L77 39M61 52L77 49"/>
                    <path d="M64 27V48L70 42L76 47V25Z" fill="#ffb44b" stroke="none"/>
                    @break
                @case('pencil')
                    <path d="M19 79L24 57L69 12Q77 6 89 22L45 70Z"/><path d="M24 57L45 70M60 22L80 38M34 63L71 31"/>
                    <path d="M19 79Q53 95 88 72" stroke-dasharray="4 7" fill="none"/>
                    @break
                @case('clock')
                    <circle cx="50" cy="55" r="32"/><path d="M50 36V55L65 64M42 12H58M50 12V23M75 30L82 22"/>
                    @break
                @case('trophy')
                    <path d="M30 30H12Q12 55 34 55M70 30H88Q88 55 66 55M26 19H74Q72 66 50 66Q28 66 26 19ZM50 66V82M32 83H68"/>
                    <path d="M50 29L54 37L63 38L56 45L58 54L50 49L42 54L44 45L37 38L46 37Z" fill="currentColor"/>
                    @break
                @default
                    <path d="M13 35H32L39 24H62L69 35H87V78H13Z"/><circle cx="50" cy="55" r="14"/><circle cx="76" cy="45" r="2"/>
            @endswitch
        </g>
    </svg>
    <svg class="absolute bottom-9 left-6 h-20 w-20 opacity-40 animate-float-reverse" viewBox="0 0 80 80" fill="currentColor">
        <path d="M28 18L33 34L49 39L33 44L28 60L23 44L7 39L23 34Z"/>
        <circle cx="56" cy="19" r="5" fill="#ffad37"/><circle cx="63" cy="51" r="3"/>
    </svg>
    <svg class="absolute bottom-[10%] right-4 hidden w-56 opacity-25 md:block" viewBox="0 0 230 90" fill="none" stroke="currentColor" stroke-width="2">
        <path stroke-dasharray="5 6" d="M4 72C70 85 114 17 81 24S104 97 189 24"/>
        <path d="M172 21L218 8L197 50L190 32Z" fill="{{ $tint }}"/><path d="M190 32L218 8"/>
    </svg>
</div>


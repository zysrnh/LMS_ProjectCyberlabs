@props(['row', 'admin' => false, 'compact' => false])
@php
    [$sky, $hill, $forest] = match (($row->id + $row->mata_pelajaran_id) % 4) {
        1 => ['#ffe4b9','#df7151','#153c58'],
        2 => ['#c9edff','#428bc1','#173566'],
        3 => ['#ceeee7','#1c9a94','#0c4454'],
        default => ['#f7ddec','#9667b8','#3e326a'],
    };
@endphp
<div aria-hidden="true" @class(['bound-book', 'compact-book' => $compact]) style="--sky:{{ $sky }};--hill:{{ $hill }};--forest:{{ $forest }}">
    <div class="book-front">
        @if($row->cover)
            <img src="{{ route($admin ? 'admin.materi.file' : 'student.materials.file',[$row,'cover']) }}" loading="lazy" alt="">
        @else
            <div class="book-print">
                <div class="book-edition">PKBM &nbsp; CSBI</div>
                <span>{{ str($row->title)->limit(36) }}</span>
                <svg viewBox="0 0 200 168" fill="none" preserveAspectRatio="xMidYMax slice">
                    <circle cx="145" cy="57" r="37" fill="#ffb553"/>
                    <path d="M6 55H86Q87 48 75 48Q72 31 54 39Q43 22 30 41Q11 37 6 55M134 71H218V42Q199 37 190 54Q172 48 164 62Q141 59 134 71" fill="#fffaf0"/>
                    <path d="M0 72L62 49L98 74L140 53L200 89V168H0" fill="var(--hill)" opacity=".5"/>
                    <path d="M0 60Q40 62 82 91Q109 103 150 80L200 66V168H0" fill="var(--hill)"/>
                    <path d="M0 95Q35 80 70 108T200 96V168H0" fill="var(--forest)" opacity=".55"/>
                    <path d="M0 107Q47 86 105 139Q163 90 200 107V168H0Z" fill="var(--forest)"/>
                    <g stroke="var(--forest)" stroke-width="2.5" stroke-linecap="round">
                        <path d="M81 25q7-1 11 6q3-8 10-10M65 16q4-1 7 4q3-5 7-6M99 40q4-1 7 4q3-5 7-6"/>
                    </g>
                    <path d="M108 134Q84 112 42 125L46 114Q78 101 108 125Q135 103 171 114L176 125Q138 113 108 134" fill="#f6bd6b"/>
                    <path d="M108 129Q91 109 48 118L54 94Q90 91 108 116Q131 90 164 94L170 118Q128 109 108 129" fill="#fff9e9"/>
                    <path d="M108 128Q103 103 63 103L68 79Q103 88 108 113Q114 88 151 79L154 103Q121 102 108 128" fill="white"/>
                    <path d="M108 129Q102 105 63 103M108 129Q121 102 154 103M108 130V113" stroke="#c4a575" stroke-width="1.4"/>
                </svg>
                <small>{{ $row->subject->nama }}</small>
            </div>
        @endif
    </div>
</div>

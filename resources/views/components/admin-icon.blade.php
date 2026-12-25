@props(['name'])
@php
    $paths = [
        'lock' => 'M6 10h12a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2zm1 0V7a5 5 0 0 1 10 0v3m-5 4v3',
        'staff' => 'M12 2l8 3v6q0 7-8 11-8-4-8-11V5zM8 11l3 3 5-6',
        'checked' => 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M8 12l3 3 5-6',
        'absensi' => 'M3 5h18v16H3zM3 10h18M8 3v4m8-4v4M8 15l3 3 5-6',
        'dashboard' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        'siswa' => 'M2 9l10-5 10 5-10 5zM6 11v6q6 5 12 0v-6M22 9v7',
        'guru' => 'M15 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2M12.5 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M16 3.5a4 4 0 0 1 0 7.5M17 14a5 5 0 0 1 5 5v2',
        'materi' => 'M3 6h7l2 2h9v12H3zM3 6V4h8l2 2h7v2M8 14h8M8 17h5',
        'tugas' => 'M6 3h12a2 2 0 0 1 2 2v16H4V5a2 2 0 0 1 2-2zm3 5h6m-6 4h6m-6 4h4',
        'penugasan' => 'M6 3h12a2 2 0 0 1 2 2v16H4V5a2 2 0 0 1 2-2zm3 5h6m-6 4h6m-6 4h4',
        'paket' => 'M12 6Q8 3 2 5v14q6-2 10 1 4-3 10-1V5q-6-2-10 1v14',
        'ujian' => 'M9 5H6a2 2 0 0 0-2 2v13q0 2 2 2h12q2 0 2-2V7q0-2-2-2h-3M9 3h6v4H9zM8 12h8M8 16h5',
        'hasil' => 'M3 3v18h18M8 16v-5m5 5V5m5 11V8',
        'leaderboard' => 'M8 21h8m-4-4v4M7 4h10v5a5 5 0 0 1-10 0V4zM7 6H4v2a3 3 0 0 0 3 3m10-5h3v2a3 3 0 0 1-3 3',
        'flame' => 'M12 3c.5 3.5-2 5.5-2 8a4 4 0 0 0 8 0c0-3-2.5-5.5-3-8-1 1.5-2 2.5-3 0zM9 14a3 3 0 0 0 6 0',
        'down' => 'M6 9l6 6 6-6',
        'next' => 'M9 5l7 7-7 7',
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'panel' => 'M3 4h18v16H3zM9 4v16',
        'exit' => 'M10 3H4v18h6M9 12h13m-5-5 5 5-5 5',
        'calendar' => 'M3 5h18v16H3zM3 10h18M8 3v4m8-4v4',
        'jadwal' => 'M3 5h18v16H3zM3 10h18M8 3v4m8-4v4M8 14h3m3 0h3m-9 4h3',
        'clock' => 'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 7v5l3 2',
        'search' => 'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6',
        'add' => 'M15 21a7 7 0 0 0-14 0M12 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M19 8v8m-4-4h8',
    ];
@endphp
<svg {{ $attributes->class('shrink-0') }} width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $paths[$name] }}"/>
</svg>

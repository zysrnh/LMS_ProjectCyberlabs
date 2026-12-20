<x-siswa-dashboard :siswa="$siswa" title="Absensi" :exams-open="$examsOpen">
    <div class="lesson-space space-y-4">
        <header>
            <h1 class="text-2xl font-bold">Absensi saya</h1>
            <p class="mt-1 text-sm text-slate-600">{{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}</p>
        </header>
        <section class="lesson-card">
            <h2 class="mb-3 text-lg font-bold">Riwayat kehadiran</h2>
            @forelse($records as $record)
                <div class="flex items-center justify-between gap-3 border-t border-blue-100 py-3">
                    <span>{{ $record->attendance_date->format('d/m/Y') }}</span>
                    <strong class="text-blue-700">{{ \App\Models\Attendance::STATUSES[$record->status] ?? $record->status }}</strong>
                </div>
            @empty
                <p class="text-sm text-slate-600">Belum ada absensi tercatat.</p>
            @endforelse
            {{ $records->links() }}
        </section>
    </div>
</x-siswa-dashboard>

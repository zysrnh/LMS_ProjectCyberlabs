<x-admin-layout>
    <x-slot:title>Detail siswa</x-slot:title>
    @php
        $profile = $student->registration?->profile ?? [];
        $fields = [
            'Nama lengkap' => $student->name,
            'NIS' => $student->nis ?: 'Belum diisi',
            'Paket' => $student->kelas?->paket?->nama ?? '—',
            'Kelas' => $student->kelas?->nama ?? '—',
        ];
        if (auth()->user()->isAdmin()) {
            $optional = [
                'Nama panggilan' => $profile['nickname'] ?? null,
                'Tempat lahir' => $profile['birth_place'] ?? null,
                'Tanggal lahir' => $profile['birth_date'] ?? null,
                'Jenis kelamin' => $profile['gender'] ?? null,
                'WhatsApp' => $profile['phone'] ?? null,
                'Email' => $student->registration?->notificationEmail(),
                'Alamat' => $profile['address'] ?? null,
            ];
            $fields = [...$fields, ...array_filter($optional, fn ($value) => filled($value))];
        }
    @endphp
    <div class="student-profile-page">
        <header class="student-profile-heading">
            <div>
                <a class="student-back-link" href="{{ route('admin.siswa.index', $returnFilters) }}">
                    <x-admin-icon name="next" class="h-4 w-4 rotate-180"/> Daftar siswa
                </a>
                <h1>Detail siswa</h1>
            </div>
        </header>

        <div class="student-profile-overview">
            <section class="student-profile-panel student-preview-panel">
                <h2>Pratinjau kartu</h2>
                <x-student-identity-preview :student="$student"/>
            </section>

            <section class="student-profile-panel">
                <h2>Data siswa</h2>
                <dl class="student-profile-fields">
                    @foreach ($fields as $label => $value)
                        <div class="{{ $label === 'Alamat' ? 'student-profile-wide' : '' }}">
                            <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>

        <div class="student-profile-history">
            <section class="student-profile-panel">
                <div class="student-list-heading">
                    <h2>Riwayat materi</h2>
                    <span class="student-count">{{ $materials->total() }} materi</span>
                </div>
                @forelse ($materials as $material)
                    <div class="student-activity-row">
                        <div><strong>{{ $material->title }}</strong><p>{{ $material->subject?->nama ?? '—' }}</p></div>
                        <span class="student-count">{{ $material->progress->first()->status() }}</span>
                    </div>
                @empty
                    <p class="student-profile-empty">Belum ada riwayat materi.</p>
                @endforelse
                <x-admin-pagination :pages="$materials->appends([...$returnFilters, 'ujian' => $attempts->currentPage()])"/>
            </section>

            <section class="student-profile-panel">
                <div class="student-list-heading">
                    <h2>Riwayat ujian</h2>
                    <span class="student-count">{{ $attempts->total() }} ujian</span>
                </div>
                @forelse ($attempts as $attempt)
                    <div class="student-activity-row">
                        <div><strong>{{ $attempt->ujian?->mataPelajaran?->nama ?? 'Ujian' }}</strong>
                            <p>{{ $attempt->started_at?->timezone('Asia/Jakarta')->format('d/m/Y H.i') ?? '—' }}</p>
                        </div>
                        <span class="student-count">{{ $attempt->status }}</span>
                    </div>
                @empty
                    <p class="student-profile-empty">Belum ada riwayat ujian.</p>
                @endforelse
                <x-admin-pagination :pages="$attempts->appends([...$returnFilters, 'materi' => $materials->currentPage()])"/>
            </section>
        </div>
    </div>
</x-admin-layout>

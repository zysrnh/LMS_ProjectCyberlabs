<x-siswa-dashboard :siswa="$siswa" title="Dashboard Siswa" :exams-open="$examsOpen">
    <div class="space-y-4 text-navy-900">
        <h1 class="text-2xl font-bold tracking-tight">Dashboard Siswa</h1>
        <section class="relative isolate flex items-center overflow-hidden rounded-3xl border border-blue-100 bg-[#e9f3ff] p-5 sm:p-8">
            <div class="relative z-10 w-full sm:w-[49%] lg:w-[44%]">
                <p class="text-sm font-semibold text-[#1860C3]">{{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}</p>
                <h2 class="mt-2 break-words text-2xl font-bold tracking-tight sm:text-3xl">Halo, {{ $profileSummary['nickname'] ?? str($siswa->name)->before(' ') }}!</h2>
                @if (!empty($profileSummary['missing']))
                    <a href="{{ route('student.profile') }}" class="group mt-2 inline-flex items-center gap-1.5 text-[13px] font-medium text-[#1860C3] transition hover:text-blue-900">
                        Lengkapi profil kamu, yuk!
                        <span class="font-semibold tabular-nums">{{ $profileSummary['filled'] }}/{{ $profileSummary['total'] }}</span>
                        <x-admin-icon name="next" class="h-4 w-4 transition motion-safe:group-hover:translate-x-0.5"/>
                    </a>
                @else
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-600">Pilih materi sesuai kelasmu dan lanjutkan belajar di LMS CSBI.</p>
                @endif
                <a class="mt-4 flex w-fit min-h-11 items-center gap-3 rounded-xl bg-[#1860C3] px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-800 motion-safe:active:scale-95"
                   href="{{ rtrim(config('services.lms.url'), '/') }}/#course" target="_blank" rel="noopener">
                    <x-admin-icon name="paket"/> Buka materi di LMS <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 19 19 5M6 5h13v13"/></svg>
                </a>
            </div>
            <img src="{{ asset('images/dashboard-siswa.webp') }}" alt="" class="absolute right-3 hidden h-[92%] w-[47%] object-contain object-right sm:block lg:w-[55%]">
        </section>

        @foreach ($ongoing as $attempt)
            <a href="{{ route('ujian.kerjakan', $attempt) }}" class="flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm font-semibold text-amber-900 transition hover:bg-amber-100">
                <x-admin-icon name="clock"/> Lanjutkan ujian {{ $attempt->ujian->mataPelajaran->nama }}
                @if ($attempt->ends_at) · sampai {{ $attempt->ends_at->timezone('Asia/Jakarta')->format('H.i') }} WIB @endif
                <x-admin-icon name="next" class="ml-auto"/>
            </a>
        @endforeach

        <div class="grid gap-4 sm:grid-cols-2">
            <a @if ($examsOpen) href="{{ route('ujian.mapel') }}" @else role="link" aria-disabled="true" @endif
               class="flex items-center gap-4 rounded-2xl border border-[#E0EBF7] bg-white p-5 transition {{ $examsOpen ? 'hover:border-blue-300 motion-safe:hover:-translate-y-0.5' : 'cursor-not-allowed' }}">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl {{ $examsOpen ? 'bg-violet-50 text-violet-600' : 'bg-amber-50 text-amber-700' }}">
                    <x-admin-icon :name="$examsOpen ? 'ujian' : 'lock'" class="h-6 w-6"/>
                </span>
                <span><strong class="block">Dashboard Ujian</strong>
                    <span class="text-[13px] text-slate-600">{{ $examsOpen ? 'Lihat daftar ujian kelasmu' : 'Akses ditutup sementara oleh admin' }}</span>
                </span>
                @if ($examsOpen)<x-admin-icon name="next" class="ml-auto text-blue-500"/>@endif
            </a>
            <a href="{{ route('ujian.nilai') }}" class="flex items-center gap-4 rounded-2xl border border-[#E0EBF7] bg-white p-5 transition hover:border-teal-300 motion-safe:hover:-translate-y-0.5">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-teal-50 text-teal-700"><x-admin-icon name="hasil" class="h-6 w-6"/></span>
                <span><strong class="block">Nilai saya</strong><span class="text-[13px] text-slate-600">{{ $published ? "$published nilai sudah terbit" : 'Belum ada nilai yang terbit' }}</span></span>
                <x-admin-icon name="next" class="ml-auto text-teal-600"/>
            </a>
        </div>
        <section class="rounded-2xl border border-[#E0EBF7] bg-white p-5 sm:p-6">
            <h2 class="mb-3 text-lg font-semibold">Aktivitas terbaru</h2>
            @forelse ($recent as $attempt)
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 py-3 text-sm">
                    <div><p class="font-semibold">{{ $attempt->ujian->mataPelajaran->nama }}</p>
                        <p class="mt-1 text-xs text-slate-500">Dikumpulkan {{ $attempt->submitted_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') }} WIB</p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold {{ $attempt->is_published ? 'bg-teal-50 text-teal-700' : 'bg-amber-50 text-amber-800' }}">
                        <x-admin-icon :name="$attempt->is_published ? 'checked' : 'clock'" class="h-4 w-4"/>
                        {{ $attempt->is_published ? 'Nilai terbit' : 'Menunggu nilai' }}
                    </span>
                </div>
            @empty
                <div class="flex flex-col items-center gap-2 py-5 text-center text-sm text-slate-500">
                    <x-admin-icon name="ujian" class="h-8 w-8 text-blue-400"/>
                    Riwayat ujianmu akan muncul di sini setelah kamu mengumpulkan jawaban.
                </div>
            @endforelse
        </section>
    </div>
</x-siswa-dashboard>

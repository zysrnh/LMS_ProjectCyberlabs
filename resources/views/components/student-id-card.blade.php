@props(['student', 'showDetail' => true])
@php
    $hasPhoto = filled($student->registration?->profile['photo_path'] ?? null);
@endphp
<article class="student-id-card">
    <div class="student-id-band">
        <img src="{{ asset('images/logo-csbi.png') }}" alt="" class="student-id-logo">
        <div><strong>CSBI Indonesia</strong><span>Kartu tanda pelajar</span></div>
        @if ($showDetail && auth()->user()->isAdmin())
            <input type="checkbox" name="students[]" value="{{ $student->id }}" form="student-bulk-delete"
                   data-student-select aria-label="Pilih {{ $student->name }}" class="student-select-checkbox ml-auto">
        @endif
    </div>
    <div class="student-id-body">
        @if ($hasPhoto)
            <img src="{{ route('admin.siswa.photo', $student->id) }}" alt="Foto {{ $student->name }}" class="student-id-photo">
        @else
            <span class="student-id-photo student-id-placeholder" aria-hidden="true">{{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}</span>
        @endif
        <div class="student-id-info">
            <h3>{{ $student->name }}</h3>
            <p>{{ $student->kelas?->paket?->nama ?? '—' }}</p>
            <p>{{ $student->kelas?->nama ?? '—' }}</p>
            @if ($student->nis)<p>NIS {{ $student->nis }}</p>@endif
        </div>
    </div>
    <div class="student-id-footer">
        <span>{{ $student->attempts_count }} ujian dikerjakan</span>
        @if ($showDetail)
            <div class="flex flex-wrap items-center justify-end gap-1">
                @if (auth()->user()->isAdmin())
                    <x-confirm-action :action="route('admin.siswa.destroy', $student->id)" :title="'Hapus siswa '.$student->name.'?'"
                        description="Akun siswa, pendaftaran, riwayat materi, dan hasil ujian terkait akan dihapus permanen." label="Hapus"/>
                @endif
                <a class="student-detail-button" href="{{ route('admin.siswa.show', ['id' => $student->id, ...request()->only(['bagian', 'paket_id', 'kelas_id', 'q', 'page'])]) }}">
                    <x-admin-icon name="next" class="h-4 w-4"/> Cek detail
                </a>
            </div>
        @endif
    </div>
</article>

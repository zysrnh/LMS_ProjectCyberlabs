@props(['student'])
<div class="student-identity-preview" aria-label="Pratinjau kartu tanda pelajar">
    <div class="identity-preview-header">
        <x-student-card-brand />
    </div>
    <div class="identity-preview-body">
        @if (filled($student->registration?->profile['photo_path'] ?? null))
            <img src="{{ route('admin.siswa.photo', $student->id) }}" alt="Foto {{ $student->name }}" class="identity-preview-photo">
        @else
            <span class="identity-preview-photo identity-preview-initial" aria-hidden="true">{{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}</span>
        @endif
        <div class="identity-preview-info">
            <small>Kartu tanda pelajar</small>
            <strong>{{ $student->name }}</strong>
            <span>{{ $student->kelas?->paket?->nama ?? '—' }} · {{ $student->kelas?->nama ?? '—' }}</span>
            <small>NIS {{ $student->nis ?: '—' }}</small>
        </div>
    </div>
    <div class="identity-preview-stripe" aria-hidden="true"></div>
</div>

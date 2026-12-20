@props(['entry'])
@php
    $profile = $entry->profile ?? [];
    $recipient = $entry->notificationEmail();
@endphp
<div class="student-list-row">
    <span class="student-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($entry->name, 0, 1)) }}</span>
    <div class="student-row-name">
        <strong>{{ $entry->name }}</strong>
        <span>{{ $entry->kelas?->paket?->nama }} · {{ $entry->kelas?->nama }}</span>
    </div>
    <span class="student-row-status">Menunggu persetujuan</span>
    <x-detail-dialog :title="'Pendaftaran · '.$entry->name">
        <dl class="student-dialog-fields">
            <div><dt>WhatsApp</dt><dd>{{ $profile['phone'] ?? '—' }}</dd></div>
            <div><dt>Tanggal lahir</dt><dd>{{ ! empty($profile['birth_date']) ? \Carbon\CarbonImmutable::parse($profile['birth_date'])->locale('id')->translatedFormat('j F Y') : '—' }}</dd></div>
            <div><dt>Jenis kelamin</dt><dd>{{ $profile['gender'] ?? '—' }}</dd></div>
            <div><dt>Alamat</dt><dd>{{ $profile['address'] ?? '—' }}</dd></div>
            @if ($recipient)<div><dt>Email</dt><dd>{{ $recipient }}</dd></div>@endif
        </dl>
        <form method="POST" action="{{ route('admin.siswa.approve', $entry) }}" class="student-dialog-form">
            @csrf
            @unless ($recipient)
                <label>Email siswa atau wali
                    <input type="email" name="notification_email" required maxlength="255" placeholder="Masukkan email">
                </label>
            @endunless
            <button class="student-primary-button">Setujui pendaftaran</button>
        </form>
        <div class="mt-3">
            <x-confirm-action :action="route('admin.siswa.registration.destroy', $entry)" :title="'Hapus pendaftaran '.$entry->name.'?'"
                description="Data formulir yang belum disetujui akan dihapus." label="Hapus pendaftaran"/>
        </div>
    </x-detail-dialog>
</div>

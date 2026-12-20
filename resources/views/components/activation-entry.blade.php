@props(['entry', 'dismissed' => false])
@php
    $recipient = $entry->notificationEmail();
@endphp
<div class="student-list-row">
    <span class="student-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($entry->name, 0, 1)) }}</span>
    <div class="student-row-name">
        <strong>{{ $entry->name }}</strong>
        <span>{{ $entry->kelas?->paket?->nama }} · {{ $entry->kelas?->nama }}</span>
    </div>
    <span class="student-row-status">{{ $dismissed ? 'Dihapus dari daftar' : 'Belum membuat PIN' }}</span>
    <x-detail-dialog :title="'Aktivasi · '.$entry->name">
        <dl class="student-dialog-fields">
            <div><dt>Paket dan kelas</dt><dd>{{ $entry->kelas?->paket?->nama }} · {{ $entry->kelas?->nama }}</dd></div>
            <div><dt>Email aktivasi</dt><dd>{{ $recipient ?: 'Belum diisi' }}</dd></div>
            @if ($entry->activation_requested_at)
                <div><dt>Minta kode baru</dt><dd>{{ $entry->activation_requested_at->timezone('Asia/Jakarta')->format('d/m/Y H.i') }} WIB</dd></div>
            @endif
        </dl>
        @if ($dismissed)
            <form method="POST" action="{{ route('admin.siswa.activation.restore', $entry) }}">
                @csrf
                @method('PATCH')
                <button class="student-primary-button">Kembalikan ke daftar</button>
            </form>
        @else
            <form method="POST" action="{{ route($recipient ? 'admin.siswa.resend' : 'admin.siswa.email', $entry) }}" class="student-dialog-form">
                @csrf
                @unless ($recipient)
                    <label>Email siswa atau wali
                        <input type="email" name="notification_email" required maxlength="255" placeholder="Masukkan email">
                    </label>
                @endunless
                <button class="student-primary-button">{{ $recipient ? 'Kirim ulang kode' : 'Kirim kode aktivasi' }}</button>
            </form>
            <div class="mt-3">
                <x-confirm-action :action="route('admin.siswa.activation.dismiss', $entry)" :title="'Hapus '.$entry->name.' dari daftar?'"
                    description="Entri dapat dikembalikan. Akun dan riwayat siswa tetap tersimpan." label="Hapus dari daftar"/>
            </div>
        @endif
    </x-detail-dialog>
</div>

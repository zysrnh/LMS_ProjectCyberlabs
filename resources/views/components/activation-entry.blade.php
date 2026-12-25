@props(['entry', 'dismissed' => false])
@php
    $recipient = $entry->notificationEmail();
@endphp
<div class="border-b border-[#e4edf7] py-3" x-data="{ open: false }">
    <div class="flex flex-wrap items-center gap-3">
        <span class="student-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($entry->name, 0, 1)) }}</span>
        <div class="student-row-name">
            <strong>{{ $entry->name }}</strong>
            <span>{{ $entry->kelas?->paket?->nama }} · {{ $entry->kelas?->nama }}</span>
        </div>
        <span class="student-row-status">{{ $dismissed ? 'Dihapus dari daftar' : 'Belum membuat PIN' }}</span>
        <button
            type="button"
            @click="open = !open"
            :aria-expanded="open.toString()"
            class="student-detail-button"
        >
            <x-admin-icon name="down" class="h-4 w-4 motion-safe:transition-transform motion-safe:duration-200" ::class="{ 'rotate-180': open }"/>
            <span x-text="open ? 'Tutup detail' : 'Cek detail'">Cek detail</span>
        </button>
    </div>

    <div
        class="grid motion-safe:transition-[grid-template-rows,opacity] motion-safe:duration-200 motion-safe:ease-out"
        :class="open ? 'grid-rows-[1fr] opacity-100 mt-3' : 'grid-rows-[0fr] opacity-0'"
    >
        <div class="overflow-hidden">
            <div class="rounded-2xl border border-[#DCE7F5] bg-[#F7FAFF] p-4 space-y-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Aktivasi · {{ $entry->name }}</p>
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div class="rounded-xl border border-[#E5ECF6] bg-white px-3.5 py-2.5">
                        <dt class="text-xs font-semibold text-slate-500">Paket dan kelas</dt>
                        <dd class="mt-0.5 font-medium text-navy-900">{{ $entry->kelas?->paket?->nama }} · {{ $entry->kelas?->nama }}</dd>
                    </div>
                    <div class="rounded-xl border border-[#E5ECF6] bg-white px-3.5 py-2.5">
                        <dt class="text-xs font-semibold text-slate-500">Email aktivasi</dt>
                        <dd class="mt-0.5 break-all font-medium text-navy-900">{{ $recipient ?: 'Belum diisi' }}</dd>
                    </div>
                    @if ($entry->activation_requested_at)
                        <div class="rounded-xl border border-[#E5ECF6] bg-white px-3.5 py-2.5 sm:col-span-2">
                            <dt class="text-xs font-semibold text-slate-500">Minta kode baru</dt>
                            <dd class="mt-0.5 font-medium text-navy-900">{{ $entry->activation_requested_at->timezone('Asia/Jakarta')->format('d/m/Y H.i') }} WIB</dd>
                        </div>
                    @endif
                </dl>
                @if ($dismissed)
                    <form method="POST" action="{{ route('admin.siswa.activation.restore', $entry) }}">
                        @csrf
                        @method('PATCH')
                        <button class="student-primary-button">Kembalikan ke daftar</button>
                    </form>
                @else
                    <div class="flex flex-wrap items-end justify-between gap-3 pt-1">
                        <form method="POST" action="{{ route($recipient ? 'admin.siswa.resend' : 'admin.siswa.email', $entry) }}" class="student-dialog-form flex-1 min-w-[220px]">
                            @csrf
                            @unless ($recipient)
                                <label>Email siswa atau wali
                                    <input type="email" name="notification_email" required maxlength="255" placeholder="Masukkan email">
                                </label>
                            @endunless
                            <button class="student-primary-button">{{ $recipient ? 'Kirim ulang kode' : 'Kirim kode aktivasi' }}</button>
                        </form>
                        <x-confirm-action :action="route('admin.siswa.activation.dismiss', $entry)" :title="'Hapus '.$entry->name.' dari daftar?'"
                            description="Entri dapat dikembalikan. Akun dan riwayat siswa tetap tersimpan." label="Hapus dari daftar"/>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

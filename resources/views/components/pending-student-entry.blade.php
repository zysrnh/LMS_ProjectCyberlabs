@props(['entry'])
@php
    $profile = $entry->profile ?? [];
    $recipient = $entry->notificationEmail();
@endphp
<div class="border-b border-[#e4edf7] py-3" x-data="{ open: false }">
    <div class="flex flex-wrap items-center gap-3">
        <span class="student-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($entry->name, 0, 1)) }}</span>
        <div class="student-row-name">
            <strong>{{ $entry->name }}</strong>
            <span>{{ $entry->kelas?->paket?->nama }} · {{ $entry->kelas?->nama }}</span>
        </div>
        <span class="student-row-status">Menunggu persetujuan</span>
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
        aria-hidden="false"
    >
        <div class="overflow-hidden">
            <div class="rounded-2xl border border-[#DCE7F5] bg-[#F7FAFF] p-4 space-y-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Pendaftaran · {{ $entry->name }}</p>
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div class="rounded-xl border border-[#E5ECF6] bg-white px-3.5 py-2.5">
                        <dt class="text-xs font-semibold text-slate-500">WhatsApp</dt>
                        <dd class="mt-0.5 font-medium text-navy-900">{{ $profile['phone'] ?? '—' }}</dd>
                    </div>
                    <div class="rounded-xl border border-[#E5ECF6] bg-white px-3.5 py-2.5">
                        <dt class="text-xs font-semibold text-slate-500">Tanggal lahir</dt>
                        <dd class="mt-0.5 font-medium text-navy-900">{{ ! empty($profile['birth_date']) ? \Carbon\CarbonImmutable::parse($profile['birth_date'])->locale('id')->translatedFormat('j F Y') : '—' }}</dd>
                    </div>
                    <div class="rounded-xl border border-[#E5ECF6] bg-white px-3.5 py-2.5">
                        <dt class="text-xs font-semibold text-slate-500">Jenis kelamin</dt>
                        <dd class="mt-0.5 font-medium text-navy-900">{{ $profile['gender'] ?? '—' }}</dd>
                    </div>
                    @if ($recipient)
                        <div class="rounded-xl border border-[#E5ECF6] bg-white px-3.5 py-2.5">
                            <dt class="text-xs font-semibold text-slate-500">Email</dt>
                            <dd class="mt-0.5 break-all font-medium text-navy-900">{{ $recipient }}</dd>
                        </div>
                    @endif
                    <div class="rounded-xl border border-[#E5ECF6] bg-white px-3.5 py-2.5 sm:col-span-2">
                        <dt class="text-xs font-semibold text-slate-500">Alamat</dt>
                        <dd class="mt-0.5 break-words font-medium text-navy-900">{{ $profile['address'] ?? '—' }}</dd>
                    </div>
                </dl>
                <div class="flex flex-wrap items-end justify-between gap-3 pt-1">
                    <form method="POST" action="{{ route('admin.siswa.approve', $entry) }}" class="student-dialog-form flex-1 min-w-[220px]">
                        @csrf
                        @unless ($recipient)
                            <label>Email siswa atau wali
                                <input type="email" name="notification_email" required maxlength="255" placeholder="Masukkan email">
                            </label>
                        @endunless
                        <button class="student-primary-button">Setujui pendaftaran</button>
                    </form>
                    <x-confirm-action :action="route('admin.siswa.registration.destroy', $entry)" :title="'Hapus pendaftaran '.$entry->name.'?'"
                        description="Data formulir yang belum disetujui akan dihapus." label="Hapus pendaftaran"/>
                </div>
            </div>
        </div>
    </div>
</div>

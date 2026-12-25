<x-admin-layout>
    <x-slot:title>Hak Akses</x-slot:title>
    <div class="overview staff-access" x-data="{ creating: @js((bool) old('creating')), search: '' }">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Penugasan guru</h1>
                <p class="mt-1 text-sm text-slate-600">Guru dapat mengelola ujian dan menilai siswa di paket yang dipilih.</p>
            </div>
            <button type="button" class="staff-save" @click="creating = !creating" :aria-expanded="creating">
                <x-admin-icon name="add"/> {{ auth()->user()->isSuperadmin() ? 'Tambah staf' : 'Tambah guru' }}
            </button>
        </div>
        @if ($errors->any())
            <p role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-700">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('admin.staff.store') }}" x-show="creating" x-cloak x-transition.opacity
              class="admin-card space-y-4" x-data="{ role: @js(old('role', 'guru')) }">
            @csrf
            <input type="hidden" name="creating" value="1">
            <h2>Akun baru</h2>
            <div class="grid gap-4 text-sm sm:grid-cols-2">
                <label>Nama lengkap
                    <input class="overview-input mt-1" name="name" value="{{ old('name') }}" required maxlength="255">
                </label>
                <label>Email
                    <input class="overview-input mt-1" name="email" type="email" value="{{ old('email') }}" required>
                </label>
                <label>Kata sandi (minimal 10 karakter)
                    <input class="overview-input mt-1" name="password" type="password" autocomplete="new-password" required minlength="10">
                </label>
                <label>Ulangi kata sandi
                    <input class="overview-input mt-1" name="password_confirmation" type="password" autocomplete="new-password" required minlength="10">
                </label>
            </div>
            @include('admin.staff-options', ['member' => null])
            <div class="flex justify-end gap-4 text-sm">
                <button type="button" @click="creating = false">Batal</button>
                <button class="staff-save">Buat akun</button>
            </div>
        </form>
        <section class="admin-card">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4">
                <h2>{{ auth()->user()->isSuperadmin() ? 'Daftar staf' : 'Daftar guru' }} ({{ $staff->count() }})</h2>
                <label class="relative">
                    <x-admin-icon name="search" class="absolute left-3 top-2.5 h-4 w-4 text-slate-500"/>
                    <input class="overview-input" type="search" x-model="search" placeholder="Cari nama atau email" aria-label="Cari staf">
                </label>
            </div>
            @forelse ($staff as $member)
                <form method="POST" action="{{ route('admin.staff.update', $member) }}"
                      class="staff-row" x-data="{ role: @js($member->role), dirty: false, editing: false }"
                      @change="dirty = true" @input="dirty = true" data-search="{{ mb_strtolower($member->name.' '.$member->email) }}"
                      x-show="$el.dataset.search.includes(search.trim().toLowerCase())">
                    @csrf
                    @method('PATCH')
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-blue-50 font-bold text-blue-700">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                        <div class="min-w-0 break-words">
                            <strong class="text-sm">{{ $member->name }}</strong>
                            <p class="text-xs text-slate-500">{{ $member->email }}</p>
                        </div>
                    </div>
                    @include('admin.staff-options', ['member' => $member])
                    <div class="flex items-center gap-2">
                        <button type="button" @click="editing = !editing" :aria-expanded="editing.toString()"
                                class="min-h-10 shrink-0 rounded-xl border border-[#E5ECF6] bg-white px-3 text-xs font-semibold text-[#1860C3] transition duration-150 hover:bg-blue-50">
                            <span x-text="editing ? 'Tutup' : 'Edit akun'"></span>
                        </button>
                        <button class="staff-save shrink-0" :disabled="!dirty" aria-label="Simpan akses {{ $member->name }}">Simpan</button>
                    </div>
                    <div x-show="editing" x-cloak x-transition.opacity.duration.150ms class="col-span-full grid grid-cols-1 gap-3.5 rounded-xl border border-[#E5ECF6] bg-[#F7F9FC] p-4 text-xs sm:grid-cols-2">
                        <label class="grid gap-1 font-medium text-slate-700">Nama lengkap
                            <input class="overview-input bg-white" name="name" value="{{ $member->name }}" required maxlength="255">
                        </label>
                        <label class="grid gap-1 font-medium text-slate-700">Email
                            <input class="overview-input bg-white" name="email" type="email" value="{{ $member->email }}" required>
                        </label>
                        <label class="grid gap-1 font-medium text-slate-700">Kata sandi baru (opsional)
                            <input class="overview-input bg-white" name="password" type="password" autocomplete="new-password" minlength="10" placeholder="Min. 10 karakter">
                        </label>
                        <label class="grid gap-1 font-medium text-slate-700">Ulangi kata sandi baru
                            <input class="overview-input bg-white" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" placeholder="Kosongkan jika tetap">
                        </label>
                    </div>
                </form>
            @empty
                <p class="py-6 text-center text-sm text-slate-500">Belum ada akun staf yang bisa diatur.</p>
            @endforelse
            <p class="pt-4 text-xs text-slate-500">Kosongkan pilihan paket untuk menghentikan akses mengajar tanpa menghapus akun atau riwayat.</p>
        </section>
    </div>
</x-admin-layout>

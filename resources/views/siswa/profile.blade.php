<x-siswa-dashboard :siswa="$siswa" title="Profil saya" :exams-open="$examsOpen">
    @php
        $field = 'mt-1.5 block w-full rounded-xl border-[#D9E5F4] bg-[#F7F9FC] px-3 py-2.5 text-[15px] font-normal text-gray-900 transition focus:border-[#1860C3] focus:ring-[#1860C3]';
    @endphp
    <div class="space-y-4 text-sm text-navy-900">
        <h1 class="text-2xl font-bold tracking-tight">Profil saya</h1>
        <form method="POST" enctype="multipart/form-data" action="{{ route('student.profile.update') }}" class="grid items-start gap-4 lg:grid-cols-[minmax(260px,1fr)_2fr]">
            @csrf
            @method('PATCH')
            <section class="min-w-0 rounded-2xl border border-blue-100 bg-white p-5 sm:p-6">
                <div class="text-center" x-data="{
                    saved: @js(!empty($profile['photo_path']) ? route('student.photo') : ''),
                    preview: '', removed: false,
                    clear() {
                        if (this.preview) URL.revokeObjectURL(this.preview);
                        this.preview = '';
                        this.$refs.file.value = '';
                        this.removed = false;
                    }
                }">
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" x-ref="file" class="hidden"
                           @change="if ($el.files[0]) { if (preview) URL.revokeObjectURL(preview); preview = URL.createObjectURL($el.files[0]); removed = false }">
                    <input type="hidden" name="remove_photo" :value="removed ? '1' : '0'">
                    <button type="button" aria-label="Pilih foto profil" @click="$refs.file.click()"
                            class="group relative mx-auto grid h-24 w-24 place-items-center rounded-full bg-blue-100 text-3xl font-bold text-[#1860C3] ring-4 ring-blue-50 transition motion-safe:active:scale-95">
                        <span x-show="removed || !(preview || saved)">{{ mb_strtoupper(mb_substr($siswa->name, 0, 1)) }}</span>
                        <template x-if="!removed && (preview || saved)">
                            <img :src="preview || saved" alt="Foto profil" class="absolute inset-0 h-full w-full rounded-full object-cover">
                        </template>
                        <span class="absolute bottom-0 right-0 grid h-8 w-8 place-items-center rounded-full bg-[#1860C3] text-white ring-2 ring-white transition group-hover:bg-blue-800">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 6h4l2-3h6l2 3h4a1 1 0 0 1 1 1v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V7a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="4"/></svg>
                        </span>
                    </button>
                    <div class="mt-2 flex flex-wrap items-center justify-center gap-x-4 text-[13px] font-semibold">
                        <button type="button" class="py-2 text-[#1860C3] hover:underline" @click="$refs.file.click()" x-text="(saved || preview) && !removed ? 'Ganti foto' : 'Unggah foto'">Unggah foto</button>
                        <button type="button" x-cloak x-show="saved || preview" class="py-2 text-red-600 hover:underline" @click="if (preview || removed) clear(); else removed = true" x-text="preview || removed ? 'Batal' : 'Hapus foto'"></button>
                    </div>
                    <p class="text-xs text-slate-500" aria-live="polite" x-text="preview || removed ? 'Pilih Simpan profil untuk menerapkan perubahan.' : 'JPG, PNG, atau WebP · Maks. 2 MB'"></p>
                    <h2 class="mt-4 break-words text-lg font-semibold">{{ $siswa->name }}</h2>
                    <p class="text-slate-600">{{ $siswa->kelas->paket->nama }} · {{ $siswa->kelas->nama }}</p>
                    <p class="mt-1 break-all text-slate-600">{{ $email }}</p>
                </div>
                <div class="my-5 border-y border-slate-100 py-4">
                    <x-profile-progress :summary="$summary"/>
                </div>
                <p class="flex gap-2 text-xs leading-relaxed text-slate-500"><x-admin-icon name="lock" class="h-4 w-4"/>Untuk mengubah nama lengkap, email, paket, atau kelas, hubungi admin CSBI.</p>
            </section>
            <section class="min-w-0 rounded-2xl border border-blue-100 bg-white p-5 sm:p-6">
                <h2 class="mb-4 text-lg font-semibold">Data diri</h2>
                @if ($errors->any())
                    <div role="alert" class="mb-4 rounded-xl bg-red-50 p-3"><x-input-error :messages="$errors->all()"/></div>
                @endif
                <div class="grid gap-4 font-medium sm:grid-cols-2">
                    <label>Nama panggilan
                        <input class="{{ $field }}" name="nickname" autocomplete="nickname" maxlength="40" value="{{ old('nickname', $profile['nickname'] ?? '') }}" placeholder="Untuk sapaan di beranda">
                    </label>
                    <label>Tempat lahir
                        <input class="{{ $field }}" name="birth_place" maxlength="100" value="{{ old('birth_place', $profile['birth_place'] ?? '') }}" placeholder="Kota atau kabupaten">
                    </label>
                    <div class="registration-choice">
                        <label for="birth_date-trigger">Tanggal lahir</label>
                        <x-admin-calendar name="birth_date" label="Tanggal lahir" :birthday="true" :max="now('Asia/Jakarta')->subDay()->toDateString()" :value="old('birth_date', $profile['birth_date'] ?? '')"/>
                    </div>
                    <div class="registration-choice">
                        <label for="gender-trigger">Jenis kelamin</label>
                        <x-custom-select name="gender" placeholder="Pilih jenis kelamin" bg-class="bg-[#F7F9FC]"
                            :options="[['value' => 'Laki-laki', 'label' => 'Laki-laki'], ['value' => 'Perempuan', 'label' => 'Perempuan']]"
                            :value="old('gender', $profile['gender'] ?? '')" :has-error="$errors->has('gender')"/>
                    </div>
                    <label class="sm:col-span-2">Nomor WhatsApp siswa atau wali
                        <input class="{{ $field }}" type="tel" name="phone" autocomplete="tel" value="{{ old('phone', $profile['phone'] ?? '') }}" required>
                    </label>
                    <label class="sm:col-span-2">Alamat tempat tinggal
                        <textarea class="{{ $field }}" rows="2" name="address" autocomplete="street-address" maxlength="500" required>{{ old('address', $profile['address'] ?? '') }}</textarea>
                    </label>
                </div>
                <div class="mt-5 flex flex-wrap items-center justify-end gap-3">
                    <a class="px-3 py-3 font-semibold text-slate-600 hover:text-blue-700" href="{{ route('student.dashboard') }}">Kembali</a>
                    <button class="ui-primary rounded-xl bg-[#1860C3] px-5 py-3 font-semibold text-white transition hover:bg-blue-800 motion-safe:active:scale-95">Simpan profil</button>
                </div>
            </section>
        </form>
    </div>
</x-siswa-dashboard>

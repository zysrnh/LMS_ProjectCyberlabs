<div class="space-y-2">
    <fieldset class="flex flex-wrap gap-2">
        <legend class="sr-only">Peran akun</legend>
        @foreach ($roles as $role)
            <label class="staff-choice">
                <input type="radio" name="role" value="{{ $role }}" x-model="role" class="sr-only">
                <span>{{ ucfirst($role) }}</span>
            </label>
        @endforeach
    </fieldset>
    <fieldset class="flex flex-wrap gap-2" x-show="role === 'guru'" :disabled="role !== 'guru'">
        <legend class="sr-only">Paket mengajar</legend>
        @foreach ($packages as $package)
            <label class="staff-choice">
                <input type="checkbox" name="packages[]" value="{{ $package->id }}"
                       @checked($member ? $member->paketAjar->contains($package) : in_array($package->id, (array) old('packages', [])))>
                <span>{{ $package->nama }}</span>
            </label>
        @endforeach
    </fieldset>
    <p class="text-xs text-slate-500" x-show="role === 'pengawas'" x-cloak>Melihat seluruh paket tanpa mengubah data.</p>
    <p class="text-xs text-slate-500" x-show="role === 'admin'" x-cloak>Mengelola seluruh paket, siswa, dan penugasan guru.</p>
</div>

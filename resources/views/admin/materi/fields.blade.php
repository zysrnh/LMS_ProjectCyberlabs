@php
    $filter = !isset($item);
    $options = $groups->mapWithKeys(fn ($group) => [$group->id => $group->kelas->map(fn ($class) => ['value'=>$class->id,'label'=>$class->nama])]);
    $package = $filter ? request('paket_id') : old('paket_id', $item->kelas?->paket_id ?? request('paket_id', $groups->count() === 1 ? $groups->first()->id : ''));
    $class = $filter ? request('kelas_id') : old('kelas_id', $item->kelas_id ?? request('kelas_id'));
    $subject = $filter ? request('mata_pelajaran_id') : old('mata_pelajaran_id', $item->mata_pelajaran_id ?? request('mata_pelajaran_id'));
@endphp
<div class="grid gap-3 sm:grid-cols-3" x-data="{ paket: @js((string)$package), kelas: @js((string)$class), options: @js($options) }"
     @custom-select-changed="if ($event.detail.name === 'paket_id') kelas = ''">
    <div>
        <label for="paket_id-trigger">Paket</label>
        <x-custom-select name="paket_id" model-expr="paket" :placeholder="$filter ? 'Semua paket' : 'Pilih paket'"
            :options="$groups->map(fn ($group) => ['value'=>$group->id,'label'=>$group->nama])->all()"/>
    </div>
    <div>
        <label for="kelas_id-trigger">Kelas</label>
        <x-custom-select name="kelas_id" model-expr="kelas" disabled-expr="!paket" options-expr="options[paket] || []"
            :placeholder="$filter ? 'Semua kelas' : 'Pilih kelas'"/>
    </div>
    <div>
        <label for="mata_pelajaran_id-trigger">Mata pelajaran</label>
        <x-custom-select name="mata_pelajaran_id" :value="$subject" :options="$subjects" :placeholder="$filter ? 'Semua mapel' : 'Pilih mapel'"/>
    </div>
</div>

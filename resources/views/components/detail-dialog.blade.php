@props(['title', 'label' => 'Cek detail'])

<div x-data class="inline-flex">
    <button type="button" @click="$refs.detail.showModal()" class="student-detail-button">
        <x-admin-icon name="next" class="h-4 w-4"/>
        {{ $label }}
    </button>
    <dialog x-ref="detail" aria-label="{{ $title }}" class="student-detail-dialog">
        <div class="student-dialog-heading">
            <h2>{{ $title }}</h2>
            <button type="button" @click="$refs.detail.close()" aria-label="Tutup detail" class="student-dialog-close">×</button>
        </div>
        {{ $slot }}
    </dialog>
</div>

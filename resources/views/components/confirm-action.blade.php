@props(['action', 'title', 'description', 'label' => 'Hapus', 'confirmLabel' => 'Ya, hapus'])

<div x-data class="inline-flex">
    <button type="button" @click="$refs.confirmDialog.showModal()"
            class="rounded-xl px-3 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-red-600 motion-safe:active:scale-95">
        {{ $label }}
    </button>
    <dialog x-ref="confirmDialog" aria-label="{{ $title }}"
            class="fixed inset-0 m-auto w-[min(90vw,420px)] rounded-2xl border border-blue-100 bg-white p-6 text-navy-900 shadow-xl backdrop:bg-slate-900/40">
        <h3 class="text-lg font-semibold">{{ $title }}</h3>
        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $description }}</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" autofocus @click="$refs.confirmDialog.close()"
                    class="rounded-xl bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-100">Batal</button>
            <form method="POST" action="{{ $action }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-xl bg-red-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800 motion-safe:active:scale-95">{{ $confirmLabel }}</button>
            </form>
        </div>
    </dialog>
</div>

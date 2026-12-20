@props(['message', 'type' => 'success'])
@if (filled($message))
    @php
        $info = $type === 'info';
        $text = match ($message) {
            'profile-updated' => 'Profil berhasil disimpan.',
            'password-updated' => 'Kata sandi berhasil diperbarui.',
            default => $message,
        };
    @endphp
    <div class="csbi-toast {{ $info ? 'is-info' : '' }}" x-cloak
         x-data="{
             open: false, timer: null,
             dismiss() { clearTimeout(this.timer); this.open = false },
             schedule() {
                 clearTimeout(this.timer);
                 this.timer = setTimeout(() => this.dismiss(), 5000);
             },
             destroy() { clearTimeout(this.timer) }
         }"
         x-init="$nextTick(() => { open = true; schedule() })"
         x-show="open" x-transition:enter="toast-motion" x-transition:enter-start="toast-hidden"
         x-transition:leave="toast-motion" x-transition:leave-end="toast-hidden"
         @mouseenter="clearTimeout(timer)" @mouseleave="if (!$el.contains(document.activeElement)) schedule()"
         @focusin="clearTimeout(timer)" @focusout="if (!$el.matches(':hover')) schedule()"
         @keydown.escape="dismiss()" @pageshow.window="if ($event.persisted) dismiss()">
        <span class="toast-symbol">
            <x-admin-icon :name="$info ? 'clock' : 'checked'" class="h-5 w-5"/>
        </span>
        <div role="status" aria-live="polite" aria-atomic="true" class="min-w-0 flex-1">
            <p class="font-semibold text-navy-900">{{ $info ? 'Informasi' : 'Berhasil' }}</p>
            <p class="mt-0.5 break-words text-[13px] leading-5 text-slate-600">{{ $text }}</p>
        </div>
        <button type="button" aria-label="Tutup notifikasi" @click="dismiss()"
                class="grid h-10 w-10 shrink-0 place-items-center rounded-xl text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus-visible:ring-2 focus-visible:ring-blue-500">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="2"><path d="M6 6l12 12M6 18 18 6"/></svg>
        </button>
    </div>
@endif

@php
    $enabled = session('siswa_id') === $siswa->id
        && (! $siswa->registration || $siswa->registration->hasPinSession());
@endphp
@if ($enabled)
<div class="relative" x-data="studentNotifications({
    listUrl: @js(route('student.notifications.index')),
    readUrl: @js(route('student.notifications.read', ['id' => '__id__'])),
    subscribeUrl: @js(route('student.notifications.subscribe')),
    publicKey: @js(config('services.webpush.public_key')),
    labels: @js([
        'new' => __('ui.notifications_new'),
        'enable' => __('ui.push_enable'),
        'enabled' => __('ui.push_enabled'),
        'denied' => __('ui.push_denied'),
        'failed' => __('ui.push_failed'),
        'unsupported' => __('ui.push_unsupported'),
    ]),
})" @click.outside="open = false">
    <button type="button" @click="open = !open; if (open) refresh()"
        class="relative flex h-9 w-9 items-center justify-center rounded-xl border border-[#D8E7F7] bg-white text-[#1860C3] transition duration-150 hover:bg-[#EEF5FC] active:scale-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-[#1860C3]"
        aria-label="{{ __('ui.notifications') }}" :aria-expanded="open.toString()">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M10 21a2 2 0 0 0 4 0"/>
        </svg>
        <span x-show="unread > 0" x-text="unread > 9 ? '9+' : unread" x-cloak class="absolute -right-1.5 -top-1.5 flex min-h-4 min-w-4 items-center justify-center rounded-full bg-[#D64545] px-1 text-[10px] font-bold leading-none text-white"></span>
    </button>
    <div x-show="open" x-cloak x-transition.opacity.duration.150ms
        class="absolute right-0 top-11 z-50 w-[min(360px,calc(100vw-32px))] overflow-hidden rounded-2xl border border-[#D8E7F7] bg-white shadow-xl">
        <div class="flex items-center justify-between border-b border-[#E5ECF6] px-4 py-3">
            <h2 class="text-sm font-bold text-[#1B2559]">{{ __('ui.notifications') }}</h2>
            <span x-show="unread > 0" x-text="unread + ' ' + labels.new" class="text-xs text-[#1860C3]"></span>
        </div>
        <div class="max-h-80 overflow-y-auto">
            <template x-if="items.length === 0"><p class="px-4 py-8 text-center text-sm text-gray-500">{{ __('ui.notifications_empty') }}</p></template>
            <template x-for="item in items" :key="item.id">
                <a :href="item.url" @click.prevent="go(item)" class="block border-b border-[#E5ECF6] px-4 py-3 transition hover:bg-[#F7F9FC] focus-visible:bg-[#EEF5FC]" :class="!item.read ? 'bg-[#F4F8FF]' : ''">
                    <div class="flex items-start justify-between gap-3"><strong class="text-sm text-[#1B2559]" x-text="item.title"></strong><small class="shrink-0 text-[11px] text-gray-400" x-text="item.time"></small></div>
                    <p class="mt-1 text-xs leading-relaxed text-gray-600" x-text="item.message"></p>
                </a>
            </template>
        </div>
        <div class="border-t border-[#E5ECF6] p-3">
            <template x-if="publicKey && supported">
                <div>
                    <button type="button" @click="enablePush()" :disabled="busy || permission === 'denied'"
                        class="w-full rounded-xl bg-[#EEF5FC] px-3 py-2 text-xs font-semibold text-[#1860C3] transition hover:bg-[#E4F0FF] active:scale-[.98] disabled:cursor-not-allowed disabled:opacity-50"
                        x-text="pushEnabled ? labels.enabled : permission === 'denied' ? labels.denied : labels.enable"></button>
                    <p x-show="error" x-text="error" class="mt-2 text-xs text-red-600"></p>
                </div>
            </template>
            <template x-if="!supported">
                <p class="text-xs text-slate-500" x-text="labels.unsupported"></p>
            </template>
        </div>
    </div>
</div>
@endif

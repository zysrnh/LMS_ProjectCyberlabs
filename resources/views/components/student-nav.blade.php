@props(['items', 'mobile' => false])
<nav aria-label="{{ __('ui.student') }}" class="{{ $mobile ? 'student-toolbar' : 'space-y-1.5' }}">
    @foreach ($items as [$route, $label, $icon])
        @php
            $locked = $icon === 'lock';
            $active = request()->routeIs($route === 'student.materials' ? 'student.materials*' : $route);
        @endphp
        <a @if ($locked) role="link" aria-disabled="true" @else href="{{ route($route) }}" @endif
            @if ($active) aria-current="page" @endif
            aria-label="{{ $locked ? __('ui.locked_exam') : $label }}" title="{{ $locked && ! $mobile ? __('ui.locked_exam') : $label }}"
            @unless ($mobile) :class="sidebarCollapsed ? 'justify-center' : 'px-3.5'" @endunless
            class="flex items-center rounded-xl font-semibold transition {{ $mobile ? 'flex-col justify-center gap-1 text-[11px]' : 'h-12 gap-3 text-sm' }}
            {{ $locked ? 'cursor-not-allowed text-slate-500' : ($active ? 'bg-[#1860C3] text-white shadow-sm' : 'text-slate-600 hover:bg-blue-50 hover:text-blue-700 motion-safe:active:scale-95') }}">
            <x-admin-icon :name="$icon"/>
            <span @unless ($mobile) x-show="!sidebarCollapsed" x-transition.opacity.duration.150ms @endunless class="whitespace-nowrap">
                {{ $locked && ! $mobile ? __('ui.locked_exam') : $label }}
            </span>
        </a>
    @endforeach
</nav>

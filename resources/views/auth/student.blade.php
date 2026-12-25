<x-guest-layout>
    @php
        [$title, $hint, $button] = match ($step) {
            'activate' => [__('ui.activate_account'), __('ui.activate_hint'), __('ui.continue_pin')],
            'pin' => isset($resetUrl) ? [__('ui.new_pin'), __('ui.new_pin_hint'), __('ui.save_new_pin')] : [__('ui.create_pin'), __('ui.create_pin_hint'), __('ui.save_pin_login')],
            default => [__('ui.welcome'), __('ui.student_login_hint'), __('ui.login')],
        };
        $field = 'mt-1.5 block w-full rounded-xl border-[#D9E5F4] bg-[#F7F9FC] px-3 py-3 text-base font-normal text-gray-900 transition focus:border-[#1860C3] focus:ring-[#1860C3]';
    @endphp
    <x-slot:title>{{ $title }}</x-slot:title>
    <div class="text-sm text-navy-900" x-data="{ help: @js(old('help') === '1' && $step === 'activate') }">
        @if ($step !== 'login' && !isset($resetUrl))
            <div class="mb-4 flex items-center justify-center gap-2 text-xs font-semibold" aria-label="{{ __('ui.verification') }}">
                @foreach (['activate' => __('ui.verification'), 'pin' => __('ui.create_pin_short')] as $key => $label)
                    @if ($loop->last)<span aria-hidden="true" class="h-px w-8 bg-blue-200"></span>@endif
                    <span @if ($step === $key) aria-current="step" @endif class="flex items-center gap-1.5 {{ $step === $key ? 'text-[#1860C3]' : 'text-slate-500' }}">
                        <span class="grid h-6 w-6 place-items-center rounded-full {{ $step === $key ? 'bg-[#1860C3] text-white' : 'bg-slate-100' }}">{{ $loop->iteration }}</span>
                        {{ $label }}
                    </span>
                @endforeach
            </div>
        @endif
        <h1 class="text-center text-2xl font-semibold"><span x-show="!help">{{ $title }}</span><span x-cloak x-show="help">{{ __('ui.admin_help') }}</span></h1>
        <p class="mb-5 mt-2 text-center leading-relaxed text-slate-600"><span x-show="!help">{{ $hint }}</span><span x-cloak x-show="help">{{ __('ui.admin_help_hint') }}</span></p>
        @if (session('status'))
            <p role="status" class="mb-4 rounded-xl bg-blue-50 p-3 text-blue-800">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="mb-4 rounded-xl bg-red-50 p-3 text-red-700">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ $resetUrl ?? route('student.'.$step) }}" @if ($step === 'activate') :action="help ? '{{ route('student.resend') }}' : '{{ route('student.activate') }}'" @endif class="space-y-4 font-medium" x-data="{ visible: false }">
            @csrf
            @if ($step !== 'pin')
                <label class="block" @if ($step === 'activate') x-cloak x-show="help" @endif>{{ $step === 'login' ? __('ui.full_name_or_email') : __('ui.full_name') }}
                    <input class="{{ $field }}" name="name" @if ($step === 'activate') :disabled="!help" @endif placeholder="{{ $step === 'login' ? __('ui.full_name_or_email') : __('ui.registered_name') }}" value="{{ old('name') }}" autocomplete="username" maxlength="255" required>
                </label>
            @endif
            @if ($step === 'activate')
                <label class="block" x-cloak x-show="help">{{ __('ui.whatsapp_number') }}
                    <input class="{{ $field }}" name="phone" :disabled="!help" type="tel" autocomplete="tel" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required>
                </label>
                <input type="hidden" name="help" :value="help ? '1' : '0'">
                <label class="block" x-show="!help" x-transition.opacity.duration.150ms>{{ __('ui.email_code') }} <span class="float-right text-xs font-normal text-slate-500">{{ __('ui.valid_15_minutes') }}</span>
                    <input class="{{ $field }} text-center tracking-widest" name="activation_code" :disabled="help" inputmode="numeric" autocomplete="one-time-code" maxlength="20" pattern="[0-9 \-]{12,20}" placeholder="{{ __('ui.twelve_digits') }}" required>
                </label>
            @else
                @foreach ($step === 'pin' ? ['pin' => __('ui.new_pin_label'), 'pin_confirmation' => __('ui.repeat_pin')] : ['pin' => __('ui.student_pin')] as $key => $label)
                    <label class="block">{{ $label }}
                        <input class="{{ $field }} text-center tracking-[0.45em]" type="password" :type="visible ? 'text' : 'password'" name="{{ $key }}" inputmode="numeric" autocomplete="{{ $step === 'pin' ? 'new-password' : 'current-password' }}" maxlength="6" pattern="[0-9]{6}" required>
                    </label>
                @endforeach
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="flex items-center gap-2 text-slate-600"><input type="checkbox" x-model="visible" class="rounded border-blue-200 text-[#1860C3]">{{ __('ui.show_pin') }}</label>
                    @if ($step === 'login')
                        <a class="font-semibold text-[#1860C3] transition hover:underline" href="{{ route('student.forgot') }}">{{ __('ui.forgot_pin') }}</a>
                    @endif
                </div>
            @endif
            <button type="submit" class="{{ $step === 'login' ? 'ui-login-button flex items-center justify-center gap-2' : '' }} w-full rounded-xl bg-[#1860C3] px-4 py-3.5 font-semibold text-white transition hover:bg-[#104da1] motion-safe:active:scale-[.98]">
                @if ($step === 'login') <x-ui-icon name="action-login"/> @endif
                <span x-show="!help">{{ $button }}</span>
                <span x-show="help" x-cloak>{{ __('ui.send_admin_request') }}</span>
            </button>
            @if ($step === 'activate')
                <div class="text-center">
                    <button type="button" @click="help = !help" class="min-h-11 rounded-xl px-2 text-[#1860C3] transition hover:bg-blue-50 motion-safe:active:scale-[.98]">
                        <span x-show="!help"><span class="font-normal text-slate-600">{{ __('ui.no_code') }}</span> {{ __('ui.admin_help') }}</span>
                        <span x-cloak x-show="help">{{ __('ui.back_to_activation') }}</span>
                    </button>
                </div>
            @endif
        </form>
        <div class="mt-4 border-t border-slate-100 pt-4 text-center text-slate-600">
            @if ($step === 'login')
                <a class="flex items-center gap-3 rounded-xl bg-blue-50 p-3 text-left transition hover:bg-blue-100 motion-safe:active:scale-[.98]" href="{{ route('student.activate') }}">
                    <x-admin-icon name="siswa" class="h-6 w-6 text-[#1860C3]"/>
                    <span class="flex-1"><strong class="block font-semibold text-[#1860C3]">{{ __('ui.first_login') }}</strong><span class="text-xs">{{ __('ui.activate_and_pin') }}</span></span>
                    <x-admin-icon name="next" class="text-[#1860C3]"/>
                </a>
                <p class="mt-4">{{ __('ui.no_account') }} <a class="font-semibold text-[#1860C3] hover:underline" href="{{ route('register') }}">{{ __('ui.register_students') }}</a></p>
            @else
                {{ __('ui.already_have_pin') }} <a class="font-semibold text-[#1860C3] hover:underline" href="{{ route('student.login') }}">{{ __('ui.login') }}</a>
            @endif
        </div>
        <div class="mt-4">
            <x-pwa-install/>
        </div>
    </div>
</x-guest-layout>

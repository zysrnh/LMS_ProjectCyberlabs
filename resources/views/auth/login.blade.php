<x-guest-layout>
    <h1 class="mb-6 text-[24px] font-semibold text-navy-900">Masuk</h1>

    @if (session('status'))
        <div class="mb-4 rounded border border-gray-200 bg-gray-50 px-3 py-2 text-[13px] text-gray-900">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-[13px] font-medium text-gray-900">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="username"
                class="h-[44px] w-full rounded border {{ $errors->has('email') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
            >
            @error('email')
                <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-[13px] font-medium text-gray-900">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                class="h-[44px] w-full rounded border {{ $errors->has('password') ? 'border-danger' : 'border-gray-200' }} bg-white px-3 text-[15px] text-gray-900 transition duration-150 focus:border-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-600/20"
            >
            @error('password')
                <p class="mt-1 text-[13px] text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center gap-2 text-[13px] text-gray-500">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="h-4 w-4 rounded border-gray-200 text-indigo-600 focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
                >
                <span>Ingat saya</span>
            </label>
        </div>

        <button
            type="submit"
            class="h-[44px] w-full rounded bg-navy-900 text-[14px] font-medium text-white transition duration-150 hover:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-indigo-600 focus:ring-offset-2"
        >
            Masuk
        </button>
    </form>
</x-guest-layout>

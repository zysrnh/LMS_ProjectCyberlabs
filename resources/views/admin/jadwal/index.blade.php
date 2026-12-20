<x-admin-layout>
    <x-slot:title>Jadwal & Kalender</x-slot:title>
    <div class="meeting-workspace">
        @if($errors->any())
            <div role="alert" class="text-sm text-red-700">{{ $errors->first() }}</div>
        @endif
        @include('admin.jadwal.meeting-calendar')
    </div>
</x-admin-layout>

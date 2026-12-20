@props(['name'])
@php
    $icons = ['action-back', 'action-delete', 'action-download', 'action-login', 'action-logout',
        'action-next', 'action-profile', 'action-register', 'action-save', 'action-upload',
        'arrow-down', 'arrow-left', 'arrow-right', 'arrow-up', 'bell', 'check', 'chevron-down',
        'chevron-left', 'chevron-right', 'close', 'copy', 'download', 'edit', 'external-link',
        'eye', 'eye-off', 'home', 'info', 'key', 'lock', 'login', 'logout', 'menu', 'plus',
        'refresh', 'search', 'settings', 'share', 'trash', 'upload', 'user', 'user-plus'];
@endphp
@if (in_array($name, $icons, true))
    <svg {{ $attributes->class('ui-kit-icon shrink-0') }} width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
        @include('components.ui-glyph.'.$name)
    </svg>
@endif

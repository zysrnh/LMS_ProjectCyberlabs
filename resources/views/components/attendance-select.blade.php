@props(['name', 'label', 'options', 'value' => '', 'submit' => false])
<div class="attendance-select" x-data="attendanceSelect(@js($options), @js((string) $value), @js($submit))"
     @click.outside="close()" @focusout="if (!$el.contains($event.relatedTarget)) close()">
    <select name="{{ $name }}" aria-label="{{ $label }}" class="overview-input" x-show="false"
            @if($submit) onchange="this.form.requestSubmit()" @endif>
        @foreach($options as $option)
            <option value="{{ $option['value'] }}" @selected((string) $value === (string) $option['value'])>{{ $option['label'] }}</option>
        @endforeach
    </select>
    <div x-cloak>
        <button type="button" class="attendance-select-trigger" x-ref="trigger" role="combobox"
                aria-label="{{ $label }}" aria-haspopup="listbox" :aria-expanded="open"
                :aria-controls="id + '-list'" :aria-activedescendant="open ? id + '-option-' + active : null"
                @click="open ? close() : show()" @keydown="handleKey($event)">
            <span class="attendance-select-value" x-text="currentLabel"></span>
            <x-admin-icon name="down" class="attendance-select-chevron h-4 w-4"/>
        </button>
        <div class="attendance-select-menu" :class="{ 'opens-up': opensUp }" x-show="open" :id="id + '-list'" role="listbox"
             aria-label="{{ $label }}" @mousedown.prevent>
            <template x-for="(option, index) in options" :key="option.value">
                <div role="option" :id="id + '-option-' + index" :aria-selected="option.value === selected"
                     :class="{ 'is-active': active === index, 'is-selected': option.value === selected }"
                     @mouseenter="active = index" @click="choose(index)">
                    <span x-text="option.label"></span>
                    <span aria-hidden="true" x-show="option.value === selected">✓</span>
                </div>
            </template>
        </div>
    </div>
</div>

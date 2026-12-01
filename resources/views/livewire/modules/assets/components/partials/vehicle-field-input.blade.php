{{--
    One input of a Vehicle info field / list field, by its type (VehicleFieldsConfigService).
    $id, $definition (type, options, ...), $options [value => label] for select / checks,
    $model: wire:model path, NULL = not bound (configurator preview), $modifier: blur | change | live
    $value: the current value (a saved select value that is no longer an option still shows), $disabled, $state: TRUE / FALSE / NULL (saved / not)
--}}
@php
    $type = $definition['type'];
    $disabled ??= FALSE;
    $state ??= NULL;
    $value ??= NULL;
    $stateClass = $state === TRUE ? 'is-valid' : ($state === FALSE ? 'is-invalid' : '');
    $bind = fn (string $modifier) => $model ? 'wire:model.' . $modifier . '="' . $model . '"' : '';
    $flash = $state !== NULL ? 'data-flash-validation' : '';
@endphp
@switch ($type)
    @case ('textarea')
        <textarea id="{{ $id }}" class="form-control form-control-sm no-border-radius {{ $stateClass }}" rows="3" {!! $bind('blur') !!} @disabled($disabled) {!! $flash !!}></textarea>
        @break
    @case ('select')
        <select id="{{ $id }}" class="form-select form-select-sm no-border-radius {{ $stateClass }}" {!! $bind('change') !!} @disabled($disabled) {!! $flash !!}>
            <option value="">—</option>
            @foreach ($options as $optionValue => $optionLabel)
                <option value="{{ $optionValue }}">{{ in_array($definition['options'], ['workers', 'sites'], TRUE) ? $optionLabel : translator($optionLabel) }}</option>
            @endforeach
            @if (is_scalar($value) && $value !== '' && !array_key_exists((string) $value, $options))
                <option value="{{ $value }}">{{ $value }}</option>
            @endif
        </select>
        @break
    @case ('switch')
        <div class="form-check form-switch">
            <input id="{{ $id }}" class="form-check-input {{ $stateClass }}" type="checkbox" {!! $bind('live') !!} @disabled($disabled) {!! $flash !!}>
        </div>
        @break
    @case ('checks')
        @php $checkOptions = array_unique(array_merge(array_keys($options), is_array($value) ? $value : [])); @endphp
        <div class="d-flex flex-wrap gap-3 border px-2 py-1 {{ $state === TRUE ? 'border-success' : ($state === FALSE ? 'border-danger' : '') }}">
            @forelse ($checkOptions as $optionValue)
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="{{ $id }}-{{ $loop->index }}" value="{{ $optionValue }}" {!! $bind('live') !!} @disabled($disabled)>
                    <label class="form-check-label small" for="{{ $id }}-{{ $loop->index }}">{{ translator($optionValue) }}</label>
                </div>
            @empty
                <small class="text-muted"><i>{{ translator('No options') }}</i></small>
            @endforelse
        </div>
        @break
    @case ('date')
        <input id="{{ $id }}" type="date" class="form-control form-control-sm no-border-radius {{ $stateClass }}" {!! $bind('change') !!} @disabled($disabled) {!! $flash !!}>
        @break
    @case ('number')
        {{-- Text, not number: 12.500,50 may be typed the Croatian way --}}
        <input id="{{ $id }}" type="text" inputmode="decimal" class="form-control form-control-sm no-border-radius text-end {{ $stateClass }}" {!! $bind('blur') !!} @disabled($disabled) {!! $flash !!}>
        @break
    @default
        <input id="{{ $id }}" type="text" class="form-control form-control-sm no-border-radius {{ $stateClass }}" {!! $bind('blur') !!} @disabled($disabled) {!! $flash !!}>
@endswitch

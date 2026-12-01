{{--
    Options editor of a select / checks field (row under the field in the vehicle fields configurator).
    $path: the row ("fieldRows.category", "customRows.x", "recordRows.service.fields.serviceType"), $label, $colspan,
    $defaults: catalog options (NULL for own fields), $maxLength
--}}
<tr wire:key="cfg-options-{{ $path }}" class="table-light">
    <td colspan="{{ $colspan }}">
        <div class="row g-2 align-items-start">
            <div class="col-md-5">
                <label class="small fw-semibold mb-1" for="cfg-options-{{ str_replace('.', '-', $path) }}">
                    {{ translator('Options of') }} <code>{{ $label }}</code> <small class="text-muted fw-normal">({{ translator('one per line, in this order') }})</small>
                </label>
                <textarea id="cfg-options-{{ str_replace('.', '-', $path) }}" class="form-control form-control-sm no-border-radius font-monospace" rows="7"
                    wire:model.blur="{{ $path }}.options" placeholder="{{ translator('Option 1') }}&#10;{{ translator('Option 2') }}"></textarea>
            </div>
            <div class="col-md-7 small">
                <ul class="text-muted ps-3 mb-2">
                    <li>{{ translator('Empty lines and duplicates are removed when you leave the box.') }}</li>
                    <li>{{ translator('Max.') }} {{ $maxLength }} {{ translator('characters per option') }}, {{ \App\Services\Config\VehicleFieldsConfigService::OPTIONS_MAX }} {{ translator('options') }}.</li>
                    <li>{{ translator('A value already saved on a vehicle that is no longer in the list stays saved and is still shown there.') }}</li>
                </ul>
                @if ($defaults !== NULL)
                    <div class="mb-2">
                        <span class="text-muted">{{ translator('Default') }}:</span>
                        @foreach ($defaults as $option) <span class="badge bg-light text-dark border no-border-radius fw-normal">{{ $option }}</span> @endforeach
                    </div>
                @endif
                <div class="d-flex gap-2">
                    @if ($defaults !== NULL)
                        <x-ui.btn type="lig.sm" icon="arrow-counterclockwise" text="{{ translator('Back to default') }}" wire:click="resetOptions('{{ $path }}')" />
                    @endif
                    <x-ui.btn type="lig.sm" icon="check-lg" text="{{ translator('Done') }}" wire:click="toggleOptions('{{ $path }}')" />
                </div>
            </div>
        </div>
    </td>
</tr>

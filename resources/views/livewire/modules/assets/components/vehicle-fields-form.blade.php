<div class="px-2 mb-3">
    @forelse ($groups as $group => $fields)
        <div class="@if (!$loop->first) mt-3 @endif">
            <b>{{ translator($group) }}</b>
            <hr class="m-0 p-0 my-2">
            <div class="row g-2">
                @foreach ($fields as $field => $definition)
                    @php $wide = in_array($definition['type'], ['textarea', 'checks'], TRUE); @endphp
                    <div class="{{ $wide ? 'col-12' : 'col-md-4 col-xl-3' }}" wire:key="vf-{{ $tab }}-{{ $field }}">
                        <div class="d-flex align-items-center gap-1 mb-1">
                            <label class="small fw-semibold text-truncate" for="vf-{{ $field }}">{{ translator($definition['label']) }}@if ($definition['required'])<span class="text-danger">*</span>@endif</label>
                            @if ($definition['help']) <x-ui.tool-tips :message="translator($definition['help'])" /> @endif
                        </div>
                        @include('livewire.modules.assets.components.partials.vehicle-field-input', [
                            'id'         => 'vf-' . $field,
                            'definition' => $definition,
                            'options'    => $options[$field] ?? [],
                            'model'      => 'form.' . $field,
                            'value'      => $form[$field] ?? NULL,
                            'disabled'   => !$canEdit,
                            'state'      => $saved['form.' . $field] ?? NULL,
                        ])
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="text-center py-3"><i>{{ translator('No fields on this tab.') }}</i></div>
    @endforelse
</div>

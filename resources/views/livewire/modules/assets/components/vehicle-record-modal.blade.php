{{-- Shown in the global modal (config/global-modal.php: vehicle-record) --}}
<div>
    @if ($problem !== NULL)
        <div class="text-center py-3"><i>{{ $problem }}</i></div>
    @elseif ($definition !== NULL)
        <div class="small text-muted mb-2">
            <b class="text-dark">{{ translator($definition['label']) }}</b> &middot; {{ $recordId ? translator('Edit entry') : translator('New entry') }}
            @if ($vehicleLabel) &middot; {{ $vehicleLabel }} @endif
        </div>
        <x-ui.card :noBodyPadding=TRUE :border=FALSE loading="save">
            <form wire:submit="save">
                <div class="row g-2">
                    @foreach ($definition['fields'] as $field => $fieldDefinition)
                        @php $wide = in_array($fieldDefinition['type'], ['textarea', 'file'], TRUE); @endphp
                        <div class="{{ $wide ? 'col-12' : 'col-md-6' }}" wire:key="vrm-{{ $field }}">
                            <div class="d-flex align-items-center gap-1 mb-1">
                                <label class="small fw-semibold" for="vrm-{{ $field }}">{{ translator($fieldDefinition['label']) }}@if ($fieldDefinition['required'])<span class="text-danger">*</span>@endif</label>
                                @if ($fieldDefinition['help']) <x-ui.tool-tips :message="translator($fieldDefinition['help'])" /> @endif
                            </div>
                            @if ($fieldDefinition['type'] === 'file')
                                @if (isset($existingFiles[$field]))
                                    <div class="small mb-1"><i class="bi bi-paperclip"></i> {{ $existingFiles[$field] }} <span class="text-muted">({{ translator('pick a new file to replace it') }})</span></div>
                                @endif
                                <input id="vrm-{{ $field }}" type="file" class="form-control form-control-sm no-border-radius @error('files.' . $field) is-invalid @enderror" wire:model="files.{{ $field }}">
                                <div wire:loading wire:target="files.{{ $field }}" class="small text-muted mt-1">{{ translator('Uploading...') }}</div>
                                @error('files.' . $field) <div class="small text-danger mt-1">{{ $message }}</div> @enderror
                            @else
                                @include('livewire.modules.assets.components.partials.vehicle-field-input', [
                                    'id'         => 'vrm-' . $field,
                                    'definition' => $fieldDefinition,
                                    'options'    => $options[$field] ?? [],
                                    'model'      => 'values.' . $field,
                                    'value'      => $values[$field] ?? NULL,
                                ])
                            @endif
                        </div>
                    @endforeach
                </div>
                <div class="d-flex justify-content-center gap-4 mt-3">
                    <x-ui.btn type="suc" icon="check-lg" text="{{ translator('Save') }}" wClickMethod="save" wire:loading.attr="disabled" wire:target="save, files" />
                    <x-ui.btn type="dan" icon="x-lg" x-on:click="window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))" />
                </div>
            </form>
        </x-ui.card>
    @endif
</div>

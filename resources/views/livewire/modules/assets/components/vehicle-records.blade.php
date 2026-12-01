<div class="px-2 mb-4">
    @if ($definition !== NULL)
        <div class="d-flex align-items-center gap-2 mt-1">
            <b>{{ translator($definition['label']) }}</b>
            <small class="text-muted">{{ $total }}</small>
            <div class="ms-auto">
                @if ($canEdit)
                    <div title="{{ translator('New entry') }}">
                        <x-ui.modal.modal-open-btn btnType="suc.sm" icon="plus-lg" targetComponent="vehicle-record" :params="['vehicleId' => $vehicleId, 'type' => $type]" />
                    </div>
                @else
                    <div title="{{ translator('You are not allowed to change the vehicle info!') }}">
                        <x-ui.btn type="suc.sm" icon="plus-lg" :disabled=TRUE />
                    </div>
                @endif
            </div>
        </div>
        <hr class="m-0 p-0 my-2">
        <div class="table-responsive">
            <table class="table table-sm small align-middle mb-1">
                <thead>
                    <tr>
                        @foreach ($columns as $field => $column)
                            @php $right = $column['type'] === 'number'; @endphp
                            <th class="text-nowrap @if ($right) text-end @endif">{{ translator($column['label']) }}</th>
                        @endforeach
                        @if ($showStateColumn) <th>{{ translator('State') }}</th> @endif
                        <th style="width: 70px"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr wire:key="vr-{{ $type }}-{{ $row['id'] }}" @class(['text-muted' => $row['look'] === 'replaced'])>
                            @foreach ($columns as $field => $column)
                                @php $cell = $row['cells'][$field] ?? NULL; @endphp
                                @if ($field === $stateField)
                                    <td>@if ($row['look']) @include('livewire.modules.assets.components.partials.vehicle-state-badge', ['look' => $row['look'], 'text' => $row['stateText']]) @endif</td>
                                @elseif ($column['type'] === 'file')
                                    <td>
                                        @if (isset($row['files'][$field]))
                                            <button type="button" class="btn btn-light btn-sm py-0 px-1 no-border-radius gray-border-color text-nowrap" wire:click="download({{ $row['id'] }}, '{{ $field }}')"
                                                title="{{ translator('Download') }} {{ $row['files'][$field]['name'] }}">
                                                <i class="bi bi-download"></i> {{ \Illuminate\Support\Str::limit($row['files'][$field]['name'], 28) }}
                                                <span class="text-muted">({{ number_format($row['files'][$field]['size'] / 1024, 0, ',', '.') }} KB)</span>
                                            </button>
                                        @else
                                            —
                                        @endif
                                    </td>
                                @else
                                    <td @class(['text-end text-nowrap' => $column['type'] === 'number', 'text-nowrap' => $column['type'] === 'date'])
                                        @if ($column['type'] === 'textarea' && $cell) title="{{ $cell }}" @endif>
                                        {{ $column['type'] === 'textarea' ? \Illuminate\Support\Str::limit((string) $cell, 80) : ($cell ?? '—') }}
                                    </td>
                                @endif
                            @endforeach
                            @if ($showStateColumn)
                                <td>@if ($row['look']) @include('livewire.modules.assets.components.partials.vehicle-state-badge', ['look' => $row['look'], 'text' => $row['stateText']]) @endif</td>
                            @endif
                            <td class="text-end text-nowrap">
                                @if ($canEdit)
                                    <button type="button" class="btn btn-light btn-sm py-0 px-1 no-border-radius gray-border-color" title="{{ translator('Edit') }}"
                                        data-trigger="global-modal" data-component="vehicle-record" data-params='@json(['vehicleId' => $vehicleId, 'type' => $type, 'recordId' => $row['id']])'>
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-light btn-sm py-0 px-1 no-border-radius gray-border-color text-danger" title="{{ translator('Delete') }}"
                                        wire:click="deleteRecord({{ $row['id'] }})" wire:confirm="{{ translator('Delete the entry?') }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + ($showStateColumn ? 2 : 1) }}" class="text-center text-muted py-2"><i>{{ translator('No entries yet.') }}</i></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($total > count($rows))
            <x-ui.btn type="lig.sm" text="{{ translator('Show more') }}" wClickMethod="showMore" />
        @endif
    @endif
</div>

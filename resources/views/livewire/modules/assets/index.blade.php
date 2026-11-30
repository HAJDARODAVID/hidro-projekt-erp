{{-- Assets -> company assets register (company_assets, see GetCompanyAssetsService) --}}
<div class="px-3">
    @php
        $badge = 'livewire.modules.employees.components.partials.certificate-state-badge';
        $money = fn ($value) => (float) $value > 0 ? number_format((float) $value, 2, ',', '.') . ' €' : '—';
        $exampleLabel = translator('Example');
        $inspectionLabels = [];
        $inspectionLabel = function (?string $type) use (&$inspectionLabels) {
            if ($type === NULL) return '';
            return $inspectionLabels[$type] ??= translator($type);
        };
    @endphp

    <x-ui.card :border=FALSE :noBodyPadding=TRUE loading="category, status, search, setCategory, resetFilters, removeExampleData">
        {{-- Example data notice + kill switch (super admins) --}}
        @if ($exampleCount > 0)
            <div class="alert alert-info no-border-radius d-flex flex-wrap align-items-center gap-2 py-2 mb-3">
                <i class="bi bi-info-circle"></i>
                <div class="flex-fill small">
                    <b>{{ translator('Example assets in the register') }}: {{ $exampleCount }}</b>,
                    {{ translator('marked') }} <span class="badge bg-info text-dark no-border-radius">{{ $exampleLabel }}</span>.
                    {{ translator('A super admin can remove them all at once.') }}
                </div>
                @if ($canRemoveExample)
                    <x-ui.btn type="dan.sm" icon="trash" text="{{ translator('Remove example data') }}" wClickMethod="openModal" />
                @endif
            </div>

            @if ($canRemoveExample)
                <x-ui.modal title="{{ translator('Remove example data') }}" :modalStatus=$modalStatus>
                    <x-ui.card :noBodyPadding=TRUE loading="closeModal, removeExampleData" :border=FALSE>
                        {{ translator('Delete all the example assets') }} (<b>{{ $exampleCount }}</b>)?
                        <div class="small text-muted mt-1">{{ translator('Real assets and the vehicles are not touched. This can not be undone.') }}</div>
                        <div class="d-flex justify-content-center gap-4 mt-3">
                            <x-ui.btn type="suc" icon="check-lg" wClickMethod="removeExampleData" />
                            <x-ui.btn type="dan" icon="x-lg" wClickMethod="closeModal" />
                        </div>
                    </x-ui.card>
                </x-ui.modal>
            @endif
        @endif

        @if (!$ok)
            <div class="alert alert-danger no-border-radius">{{ $message }}</div>
        @else
            {{-- Summary of the filtered assets --}}
            <div class="row g-2 mb-3">
                <div class="col-6 col-md-3">
                    <div class="border p-2 h-100">
                        <div class="small text-muted">{{ translator('Assets') }}</div>
                        <div class="fs-4 fw-bold lh-1">{{ $summary['count'] }}</div>
                        <div class="small text-muted">{{ $statusLabels['in-use'] }}: {{ $summary['in_use'] }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border p-2 h-100">
                        <div class="small text-muted">{{ translator('Purchase value') }}</div>
                        <div class="fs-5 fw-bold lh-1">{{ $money($summary['purchase_value']) }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border p-2 h-100">
                        <div class="small text-muted">{{ translator('Book value') }}</div>
                        <div class="fs-5 fw-bold lh-1">{{ $money($summary['book_value']) }}</div>
                        <div class="small text-muted">{{ translator('straight-line depreciation') }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border p-2 h-100">
                        <div class="small text-muted">{{ translator('Inspections') }}</div>
                        <div class="d-flex flex-wrap gap-2 mt-1">
                            <div>@include($badge, ['state' => 'expired', 'text' => $stateLabels['expired']]) <b>{{ $summary['inspections_expired'] }}</b></div>
                            <div>@include($badge, ['state' => 'due-soon', 'text' => $stateLabels['due-soon']]) <b>{{ $summary['inspections_due_soon'] }}</b></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Categories, also a filter --}}
            <div class="d-flex flex-wrap gap-2 mb-2">
                @foreach ($categories as $key => $item)
                    <button type="button" wire:key="ca-cat-{{ $key }}" wire:click="setCategory('{{ $key }}')"
                        class="btn btn-sm no-border-radius shadow-sm {{ $category === $key ? 'btn-primary' : 'btn-light gray-border-color' }}">
                        <i class="bi bi-{{ $item['icon'] }}"></i> {{ $categoryLabels[$key] }}
                        <span class="badge bg-secondary no-border-radius">{{ $item['count'] }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Filters --}}
            <div class="row g-2 mb-2">
                <div class="col-md-5">
                    <input type="text" class="form-control form-control-sm no-border-radius" placeholder="{{ translator('Search inventory nr, name, serial nr, plates, location, person') }}" wire:model.live.debounce.300ms="search">
                </div>
                <div class="col-md-3">
                    <select class="form-select form-select-sm no-border-radius" wire:model.live="category">
                        <option value="">{{ translator('All categories') }}</option>
                        @foreach ($categoryLabels as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select class="form-select form-select-sm no-border-radius" wire:model.live="status">
                        <option value="">{{ translator('All statuses') }}</option>
                        @foreach ($statusLabels as $key => $label) <option value="{{ $key }}">{{ $label }}</option> @endforeach
                    </select>
                </div>
                <div class="col-md-1 d-grid">
                    <button type="button" class="btn btn-sm btn-light gray-border-color no-border-radius shadow-sm" wire:click="resetFilters" title="{{ translator('Reset filters') }}"><i class="bi bi-x-lg"></i></button>
                </div>
            </div>

            {{-- Register --}}
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ translator('Inventory nr') }}</th>
                            <th>{{ translator('Asset') }}</th>
                            <th>{{ translator('Category') }}</th>
                            <th>{{ translator('Location') }}</th>
                            <th>{{ translator('Assigned to') }}</th>
                            <th class="text-end">{{ translator('Purchase price') }}</th>
                            <th class="text-end">{{ translator('Book value') }}</th>
                            <th>{{ translator('Status') }}</th>
                            <th>{{ translator('Next inspection') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assets as $asset)
                            <tr wire:key="ca-asset-{{ $asset->id }}" @class(['text-muted' => $asset->isDecommissioned()])>
                                <td class="text-nowrap fw-semibold">{{ $asset->inventoryNumber ?? '—' }}</td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        @if ($asset->vehicleId)
                                            <a href="{{ route('getVehicleInfo', ['vehicle' => $asset->vehicleId]) }}" class="fw-semibold" title="{{ translator('Vehicle info') }}">{{ $asset->plates }}</a>
                                            <x-v-divider px=0 />
                                        @endif
                                        <span>{{ $asset->name }}</span>
                                        @if ($asset->isExample) <span class="badge bg-info text-dark no-border-radius">{{ $exampleLabel }}</span> @endif
                                    </div>
                                    @php $details = array_filter([$asset->brandModel() !== $asset->name ? $asset->brandModel() : NULL, $asset->serialNumber]); @endphp
                                    @if ($details)
                                        <div class="text-muted">{{ implode(' · ', $details) }}</div>
                                    @endif
                                    @if ($asset->note)
                                        <div class="text-muted fst-italic"><i class="bi bi-chat-left-text"></i> {{ $asset->note }}</div>
                                    @endif
                                </td>
                                <td class="text-nowrap"><i class="bi bi-{{ $categoryIcons[$asset->category] ?? 'box' }}"></i> {{ $categoryLabels[$asset->category] ?? $asset->category }}</td>
                                <td>{{ $asset->location ?? '—' }}</td>
                                <td>{{ $asset->assignedTo ?? '—' }}</td>
                                <td class="text-end text-nowrap">
                                    {{ $money($asset->purchasePrice) }}
                                    <div class="text-muted">{{ $asset->purchaseDate?->format('d.m.Y') }}</div>
                                </td>
                                <td class="text-end text-nowrap">{{ $money($asset->bookValue()) }}</td>
                                <td><span class="badge bg-{{ $statusColors[$asset->status] ?? 'secondary' }} no-border-radius">{{ $statusLabels[$asset->status] ?? $asset->status }}</span></td>
                                <td class="text-nowrap">
                                    @if ($asset->nextInspection && !$asset->isDecommissioned())
                                        @php $state = $asset->inspectionStatus(); @endphp
                                        @include($badge, ['state' => $state, 'text' => $stateLabels[$state]])
                                        <div>{{ $inspectionLabel($asset->inspectionType) }}: {{ $asset->nextInspection->format('d.m.Y') }}</div>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-3"><i>{{ translator('No assets found.') }}</i></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>

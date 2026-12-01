<div class="px-2">
    @php
        $badge = 'livewire.modules.assets.components.partials.vehicle-state-badge';
        $lookText = ['valid' => 'Valid', 'due-soon' => 'Due soon', 'expired' => 'Expired', 'no-expiry' => 'No expiry', 'info' => 'No expiry'];
    @endphp

    @if (empty($overview))
        <div class="text-center py-3"><i>{{ translator('Vehicle not found!') }}</i></div>
    @else
        <div class="row g-4 mt-0">
            {{-- Picture + key facts --}}
            <div class="col-lg-4">
                <div class="border d-flex justify-content-center align-items-center p-2 bg-light" style="min-height: 200px">
                    @if ($picture && !$errors->has('picture'))
                        <img src="{{ $picture->temporaryUrl() }}" class="img-fluid" style="max-height: 230px" alt="{{ $overview['label'] }}">
                    @else
                        <img src="{{ $overview['avatarUrl'] }}" class="img-fluid" style="max-height: 230px" alt="{{ $overview['label'] }}">
                    @endif
                </div>
                @if ($canEdit)
                    <div class="mt-2" x-data>
                        <input type="file" accept="image/png,image/jpeg,image/webp" class="d-none" x-ref="vehiclePicture" wire:model="picture">
                        @if ($picture && !$errors->has('picture'))
                            <div class="d-flex gap-2">
                                <x-ui.btn type="suc.sm" icon="save" text="{{ translator('Save picture') }}" action="savePicture" />
                                <x-ui.btn type="lig.sm" icon="x-lg" text="{{ translator('Cancel') }}" action="cancelPicture" />
                            </div>
                        @else
                            <button type="button" class="btn btn-sm btn-light gray-border-color no-border-radius shadow" x-on:click="$refs.vehiclePicture.click()">
                                <i class="bi bi-image"></i> {{ $overview['hasAvatar'] ? translator('Change picture') : translator('Add picture') }}
                            </button>
                        @endif
                        <div wire:loading wire:target="picture" class="small text-muted mt-1">{{ translator('Uploading...') }}</div>
                        @error('picture') <div class="small text-danger mt-1">{{ $message }}</div> @enderror
                    </div>
                @endif

                <table class="table table-sm small mt-2 mb-0">
                    <tbody>
                        <tr>
                            <td class="text-muted" style="width: 42%">{{ translator('Status') }}</td>
                            <td><span @class(['badge no-border-radius', 'bg-success' => $overview['active'], 'bg-danger' => !$overview['active']])>{{ translator($overview['status']) }}</span></td>
                        </tr>
                        @foreach ($facts as $fact)
                            <tr>
                                <td class="text-muted">{{ $fact['label'] }}</td>
                                <td class="fw-semibold">{{ $fact['value'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="col-lg-8">
                {{-- Figures --}}
                <div class="row g-2">
                    @foreach ($figures as $figure)
                        <div class="col-sm-6 col-xl-4">
                            <div class="border px-3 py-2 h-100">
                                <div class="small text-muted">{{ $figure['label'] }}</div>
                                <div class="fs-5 fw-bold text-nowrap">{{ $figure['value'] }}</div>
                                <div class="small text-muted">{{ $figure['sub'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Needs attention --}}
                <div class="mt-3">
                    <b>{{ translator('Needs attention') }}</b>
                    <hr class="m-0 p-0 my-2">
                    @forelse ($attention as $item)
                        <div class="d-flex flex-wrap align-items-baseline gap-2 py-1 border-bottom small">
                            <span style="width: 100px">@include($badge, ['look' => $item['look'], 'text' => $item['label']])</span>
                            <span class="flex-fill">{{ $item['text'] }}</span>
                            <span class="text-muted">{{ $item['when'] }}</span>
                        </div>
                    @empty
                        <div class="small text-muted"><i class="bi bi-check-circle text-success"></i> {{ translator('Nothing needs attention.') }}</div>
                    @endforelse
                </div>

                {{-- Upcoming deadlines --}}
                <div class="mt-3">
                    <b>{{ translator('Upcoming deadlines') }}</b>
                    <hr class="m-0 p-0 my-2">
                    @if (empty($upcoming))
                        <div class="small text-muted">{{ translator('No deadlines yet: add them on the deadlines tab.') }}</div>
                    @else
                        <table class="table table-sm small mb-0">
                            <thead>
                                <tr>
                                    <th>{{ translator('What') }}</th>
                                    <th>{{ translator('Due') }}</th>
                                    <th class="text-end">{{ translator('Left') }}</th>
                                    <th>{{ translator('State') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($upcoming as $item)
                                    @php $days = (int) now()->startOfDay()->diffInDays($item['due'], FALSE); @endphp
                                    <tr>
                                        <td>{{ $item['item'] }}</td>
                                        <td class="text-nowrap">{{ $item['due']->format('d.m.Y') }}</td>
                                        <td class="text-end text-nowrap">{{ $days < 0 ? translator('overdue') . ' ' . abs($days) : $days }} {{ translator('days') }}</td>
                                        <td>@include($badge, ['look' => $item['look'] === 'no-expiry' ? 'info' : $item['look'], 'text' => $item['label'] ?? translator($lookText[$item['look']] ?? $item['look'])])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

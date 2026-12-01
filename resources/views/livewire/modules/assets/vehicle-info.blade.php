<div class="px-3 flex-fill h-100 d-flex flex-column" style="min-height: 85vh !important" id='module_container'>
    <x-ui.card :border=FALSE :noBodyPadding=TRUE class="h-100 d-flex flex-column">
        <div class="row flex-fill g-0 gap-3">
            {{-- Vehicles --}}
            <div class="col-md-3 d-flex flex-column">
                <x-ui.card title="{{ translator('Vehicles') }}" class="flex-fill d-flex flex-column">
                    <x-slot:headerActions>
                        @if ($canCreate)
                            <div title="{{ translator('New vehicle') }}">
                                <x-ui.modal.modal-open-btn btnType="suc.sm" icon="plus-lg" targetComponent="create-vehicle" />
                            </div>
                        @else
                            <div title="{{ translator('You are not allowed to create vehicles!') }}">
                                <x-ui.btn type="suc.sm" icon="plus-lg" :disabled=TRUE />
                            </div>
                        @endif
                    </x-slot:headerActions>
                    <x-ui.input size="sm" placeholder="{{ translator('Search') }}" wModel="vehicleSearch" wModelEvent="live.debounce.250ms" :removeAddOnXP=TRUE>
                        @if ($vehicleSearch != NULL || $vehicleSearch != "")
                            <x-slot:append>
                                <x-ui.btn type="lig.sm" icon="trash" wClickMethod="resetVehicleSearchInput" />
                            </x-slot:append>
                        @endif
                    </x-ui.input>
                    <div class="form-check form-switch small mt-2 mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="vi-show-decommissioned" wire:model.live="showDecommissioned">
                        <label class="form-check-label" for="vi-show-decommissioned">{{ translator('Show decommissioned') }}</label>
                    </div>
                    <hr class="m-0 my-2">
                    <div class="p-3 pt-0" style="position: absolute;top: 0; right: 0; bottom: 0; left: 0; margin-top: 95px;margin-bottom: 10px; overflow-y: auto">
                        <x-ui.list-group>
                            @forelse ($vehicles as $vehicle)
                                @php $isSelected = $vehicle['id'] == $selectedVehicle; @endphp
                                <x-ui.list-item :selected=$isSelected wClickMethod="selectVehicle" wClickParam="{{ $vehicle['id'] }}" wire:key="vi-vehicle-{{ $vehicle['id'] }}">
                                    <x-slot:slotLeft>
                                        <div class="d-flex gap-2">
                                            <div class="fw-semibold text-nowrap">{{ $vehicle['plates'] }}</div>
                                            <x-v-divider px=0 />
                                            <div class="text-truncate">{{ $vehicle['name'] }}</div>
                                        </div>
                                    </x-slot:slotLeft>
                                    <x-slot:slotRight>
                                        <ul class="custom-list"><li class="status-{{ $vehicle['indicator'] }}"></li></ul>
                                    </x-slot:slotRight>
                                </x-ui.list-item>
                            @empty
                                <div class="text-center small text-muted py-2"><i>{{ translator('No vehicles found.') }}</i></div>
                            @endforelse
                        </x-ui.list-group>
                    </div>
                </x-ui.card>
            </div>

            {{-- Selected vehicle --}}
            <div class="col-md d-flex flex-column">
                <x-ui.card class="flex-fill d-flex flex-column" headerHight=48 loading='selectVehicle, selectTab'>
                    <x-slot:title>
                        <div class="d-flex gap-2 align-items-center">
                            <div class="">{{ translator('Vehicle info') }}@if ($selectedVehicleData): <span class="fw-bold">{{ $selectedVehicleData->label() }}</span>@endif</div>
                            <x-v-divider class="align-self-stretch" />
                            <x-ui.nav-tabs :tabs=$tabs :selectedTab=$activeTab py=1/>
                        </div>
                    </x-slot:title>
                    @if ($selectedVehicleData)
                        {{-- Decommission / back in use (global modal change-vehicle-status): for the vehicle, so on every tab --}}
                        <x-slot:headerActions>
                            @php
                                $vehicleActive = $selectedVehicleData->isActive();
                                $statusBtn = $vehicleActive ? ['type' => 'dan.sm', 'icon' => 'x-octagon'] : ['type' => 'suc.sm', 'icon' => 'arrow-counterclockwise'];
                            @endphp
                            @if ($canChangeStatus)
                                <div title="{{ $vehicleActive ? translator('Decommission') : translator('Back in use') }}">
                                    <x-ui.modal.modal-open-btn :btnType="$statusBtn['type']" :icon="$statusBtn['icon']" targetComponent="change-vehicle-status" :params="['vehicleId' => $selectedVehicleData->id]" />
                                </div>
                            @else
                                <div title="{{ translator('You are not allowed to change the vehicle status!') }}">
                                    <x-ui.btn :type="$statusBtn['type']" :icon="$statusBtn['icon']" :disabled=TRUE />
                                </div>
                            @endif
                        </x-slot:headerActions>
                        @switch ($activeTab)
                            @case ('mileage')
                                @livewire('modules.assets.components.vehicle-mileage-log', ['vehicleId' => $selectedVehicleData->id], key('vehicle-info-mileage-' . $selectedVehicleData->id))
                                @break
                            @default
                                @livewire('modules.assets.components.vehicle-basic-info', ['vehicleId' => $selectedVehicleData->id], key('vehicle-info-basic-info-' . $selectedVehicleData->id))
                        @endswitch
                    @else
                        <div class="d-flex justify-content-center"><div class="py-3"><i>{{ translator('No vehicle selected!') }}</i></div></div>
                    @endif
                </x-ui.card>
            </div>
        </div>
    </x-ui.card>
</div>

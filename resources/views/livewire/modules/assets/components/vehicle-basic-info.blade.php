<div class="px-2">
    @php
        $badge = 'livewire.modules.employees.components.partials.certificate-state-badge';
        $km = fn ($value) => $value === NULL ? '—' : number_format($value, 0, ',', '.') . ' km';
    @endphp

    @if (empty($overview))
        <div class="text-center py-3"><i>{{ translator('Vehicle not found!') }}</i></div>
    @else
        <div class="row mt-1 px-2">
            {{-- Fields --}}
            <div class="col-md-7">
                <b>{{ translator('Basic info') }}</b>
                <hr class="m-0 p-0 my-2">
                <div class="row">
                    <div class="col-md-4"><x-ui-input :disabled="!$canEdit" size="sm" label="{{ translator('Plates') }}" model="vehicleInfo.plates" :saved=$saved maxlength="20" /></div>
                    <div class="col-md-4"><x-ui-input :disabled="!$canEdit" size="sm" label="{{ translator('Brand') }}" model="vehicleInfo.brand" :saved=$saved /></div>
                    <div class="col-md-4"><x-ui-input :disabled="!$canEdit" size="sm" label="{{ translator('Model') }}" model="vehicleInfo.model" :saved=$saved /></div>
                </div>
                <div class="row mt-2">
                    <div class="col-md-6"><x-ui-input :disabled="!$canEdit" type="date" size="sm" label="{{ translator('Registration valid until') }}" model="vehicleInfo.valid_to" event="change" :saved=$saved /></div>
                    <div class="col-md-6"><x-ui-input :disabled="!$canEdit" type="date" size="sm" label="{{ translator('Date of production') }}" model="vehicleInfo.dop" event="change" :saved=$saved /></div>
                </div>
                <hr>
                <b>{{ translator('Purchase & service') }}</b>
                <hr class="m-0 p-0 my-2">
                <div class="row">
                    <div class="col-md-4"><x-ui-input :disabled="!$canEdit" size="sm" label="{{ translator('Purchase price') }} (€)" model="vehicleInfo.purchase_price" :saved=$saved inputmode="decimal" /></div>
                    <div class="col-md-4"><x-ui-input :disabled="!$canEdit" size="sm" label="{{ translator('Last service at (km)') }}" model="vehicleInfo.last_service_at" :saved=$saved inputmode="numeric" /></div>
                    <div class="col-md-4"><x-ui-input :disabled="!$canEdit" size="sm" label="{{ translator('Service every (km)') }}" model="vehicleInfo.service_every" :saved=$saved inputmode="numeric" /></div>
                </div>

                {{-- Overview --}}
                <hr>
                <b>{{ translator('Overview') }}</b>
                <hr class="m-0 p-0 my-2">
                <table class="table table-sm small mb-2">
                    <tbody>
                        <tr>
                            <td class="text-muted" style="width: 45%">{{ translator('Inventory nr') }}</td>
                            <td class="fw-semibold">{{ $overview['inventoryNumber'] ?? '—' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ translator('Status') }}</td>
                            <td>
                                <span @class(['badge no-border-radius', 'bg-success' => $overview['active'], 'bg-danger' => !$overview['active']])>{{ translator($overview['status']) }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ translator('Registration') }}</td>
                            <td>
                                @if ($overview['validTo'])
                                    {{ $overview['validTo']->format('d.m.Y') }}
                                    @include($badge, ['state' => $overview['registrationStatus']])
                                    @if ($overview['registrationDaysLeft'] !== NULL)
                                        <span class="text-muted">
                                            ({{ $overview['registrationDaysLeft'] < 0 ? translator('overdue') . ' ' . abs($overview['registrationDaysLeft']) : translator('in') . ' ' . $overview['registrationDaysLeft'] }} {{ translator('days') }})
                                        </span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ translator('Current mileage') }}</td>
                            <td>{{ $km($overview['currentMileage']) }} <span class="text-muted">({{ translator('last mileage entry') }})</span></td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ translator('Next service at') }}</td>
                            <td>
                                @if ($overview['nextServiceAt'] !== NULL)
                                    {{ $km($overview['nextServiceAt']) }}
                                    @if ($overview['kmToService'] !== NULL)
                                        @php
                                            $serviceText = $overview['kmToService'] < 0
                                                ? translator('overdue') . ' ' . $km(abs($overview['kmToService']))
                                                : translator('in') . ' ' . $km($overview['kmToService']);
                                        @endphp
                                        @include($badge, ['state' => $overview['serviceStatus'], 'text' => $serviceText])
                                    @endif
                                @else
                                    <span class="text-muted">{{ translator('Set the last service and the service interval.') }}</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Picture --}}
            <div class="col-md-5">
                <b>{{ translator('Picture') }}</b>
                <hr class="m-0 p-0 my-2">
                <div class="border d-flex justify-content-center align-items-center p-2" style="min-height: 220px">
                    @if ($picture && !$errors->has('picture'))
                        <img src="{{ $picture->temporaryUrl() }}" class="img-fluid" style="max-height: 260px" alt="{{ $overview['label'] }}">
                    @else
                        <img src="{{ $overview['avatarUrl'] }}" class="img-fluid" style="max-height: 260px" alt="{{ $overview['label'] }}">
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
            </div>
        </div>
    @endif
</div>

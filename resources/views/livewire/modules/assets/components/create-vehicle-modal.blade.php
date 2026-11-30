{{-- Shown in the global modal (config/global-modal.php: create-vehicle) --}}
<div>
    @if (!$allowed)
        <div class="text-center py-3"><i>{{ translator('You are not allowed to create vehicles!') }}</i></div>
    @else
        <x-ui.card :noBodyPadding=TRUE :border=FALSE loading="create">
            <div class="row g-3 px-1">
                {{-- Required --}}
                <div class="col-md-6">
                    <label class="small fw-semibold mb-1" for="cv-plates">{{ translator('Plates') }}<span class="text-danger">*</span></label>
                    <input id="cv-plates" type="text" class="form-control form-control-sm no-border-radius" maxlength="20" placeholder="VŽ-123-AB" wire:model="form.plates" wire:keydown.enter="create" autofocus>
                </div>
                <div class="col-md-6">
                    <label class="small fw-semibold mb-1" for="cv-valid-to">{{ translator('Registration valid until') }}<span class="text-danger">*</span></label>
                    <input id="cv-valid-to" type="date" class="form-control form-control-sm no-border-radius" wire:model="form.valid_to">
                </div>
                <div class="col-md-6">
                    <label class="small fw-semibold mb-1" for="cv-brand">{{ translator('Brand') }}<span class="text-danger">*</span></label>
                    <input id="cv-brand" type="text" class="form-control form-control-sm no-border-radius" maxlength="255" placeholder="Peugeot" wire:model="form.brand" wire:keydown.enter="create">
                </div>
                <div class="col-md-6">
                    <label class="small fw-semibold mb-1" for="cv-model">{{ translator('Model') }}<span class="text-danger">*</span></label>
                    <input id="cv-model" type="text" class="form-control form-control-sm no-border-radius" maxlength="255" placeholder="Boxer 2.2 HDi" wire:model="form.model" wire:keydown.enter="create">
                </div>

                {{-- Optional --}}
                <div class="col-md-6">
                    <label class="small fw-semibold mb-1" for="cv-dop">{{ translator('Date of production') }}</label>
                    <input id="cv-dop" type="date" class="form-control form-control-sm no-border-radius" wire:model="form.dop">
                </div>
                <div class="col-md-6">
                    <label class="small fw-semibold mb-1" for="cv-price">{{ translator('Purchase price') }} (€)</label>
                    <input id="cv-price" type="text" inputmode="decimal" class="form-control form-control-sm no-border-radius" placeholder="25.000,00" wire:model="form.purchase_price">
                </div>
                <div class="col-md-6">
                    <label class="small fw-semibold mb-1" for="cv-last-service">{{ translator('Last service at (km)') }}</label>
                    <input id="cv-last-service" type="text" inputmode="numeric" class="form-control form-control-sm no-border-radius" wire:model="form.last_service_at">
                </div>
                <div class="col-md-6">
                    <label class="small fw-semibold mb-1" for="cv-service-every">{{ translator('Service every (km)') }}</label>
                    <input id="cv-service-every" type="text" inputmode="numeric" class="form-control form-control-sm no-border-radius" placeholder="30.000" wire:model="form.service_every">
                </div>

                <div class="col-12">
                    <small class="text-muted">{{ translator('The picture is added in Vehicle info after the vehicle is created.') }}</small>
                </div>
            </div>

            <div class="d-flex justify-content-end pt-3 px-1">
                <x-ui.btn type="suc" icon="plus-lg" text="{{ translator('Create') }}" action="create" />
            </div>
        </x-ui.card>
    @endif
</div>

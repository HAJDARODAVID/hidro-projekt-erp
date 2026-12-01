{{-- Shown in the global modal (config/global-modal.php: change-vehicle-status) --}}
<div>
    @if (!$vehicle)
        <div class="text-center py-3"><i>{{ translator('Vehicle not found!') }}</i></div>
    @elseif (!$canChange)
        <div class="text-center py-3"><i>{{ translator('You are not allowed to change the vehicle status!') }}</i></div>
    @else
        <x-ui.card :noBodyPadding=TRUE loading="changeStatus" :border=FALSE>
            @if ($decommission)
                <div class="d-flex">
                    {{ translator('Decommission the vehicle:') }} &nbsp;<b>{{ $vehicle->label() }}</b>?
                </div>
                <div class="small text-muted mt-1">{{ translator('It can no longer be picked in the workday diary. The mileage log is kept.') }}</div>
            @else
                <div class="d-flex">
                    {{ translator('Put the vehicle back in use:') }} &nbsp;<b>{{ $vehicle->label() }}</b>?
                </div>
            @endif
            <div class="d-flex justify-content-center gap-4 mt-3">
                <x-ui.btn type="suc" icon="check-lg" wClickMethod="changeStatus" />
                {{-- Cancel: the global modal closes on Escape, no request needed --}}
                <x-ui.btn type="dan" icon="x-lg" x-on:click="window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))" />
            </div>
        </x-ui.card>
    @endif
</div>

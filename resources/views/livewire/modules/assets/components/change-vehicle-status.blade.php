<div>
    @if ($vehicle)
        @php $active = $vehicle->isActive(); @endphp
        <div title="{{ $canChange ? ($active ? translator('Decommission') : translator('Back in use')) : translator('You are not allowed to change the vehicle status!') }}">
            <x-ui.btn
                :type="($active ? 'dan' : 'suc') . ($small ? '.sm' : '')"
                :icon="$active ? 'x-octagon' : 'arrow-counterclockwise'"
                :text="$small ? NULL : ($active ? translator('Decommission') : translator('Back in use'))"
                wClickMethod="openModal"
                :disabled="!$canChange" />
        </div>

        <x-ui.modal title="{{ $active ? translator('Decommission vehicle') : translator('Back in use') }}" :modalStatus=$modalStatus>
            <x-ui.card :noBodyPadding=TRUE loading="closeModal, changeStatus" :border=FALSE>
                @if ($active)
                    {{ translator('Decommission the vehicle') }} <b>{{ $vehicle->label() }}</b>?
                    <div class="small text-muted mt-1">{{ translator('It can no longer be picked in the workday diary. The mileage log is kept.') }}</div>
                @else
                    {{ translator('Put the vehicle back in use') }} <b>{{ $vehicle->label() }}</b>?
                @endif
                <div class="d-flex justify-content-center gap-4 mt-3">
                    <x-ui.btn type="suc" icon="check-lg" wClickMethod="changeStatus" />
                    <x-ui.btn type="dan" icon="x-lg" wClickMethod="closeModal" />
                </div>
            </x-ui.card>
        </x-ui.modal>
    @endif
</div>

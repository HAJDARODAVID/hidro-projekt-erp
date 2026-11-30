<div class="d-flex gap-1">
    <a class="btn btn-primary btn-sm shadow no-border-radius" href="{{ route('getVehicleInfo', ['vehicle' => $row->id]) }}" title="{{ translator('Vehicle info') }}">
        <i class="bi bi-pen"></i>
    </a>
    <x-v-divider />
    @livewire('modules.assets.components.change-vehicle-status', ['vehicleId' => $row->id], key('change-vehicle-status-' . $row->id . now()))
</div>

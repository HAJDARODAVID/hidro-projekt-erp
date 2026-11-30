<?php

namespace App\Livewire\Modules\Assets\Components;

use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Services\Application\Acl\AclService;
use App\Services\Assets\Vehicles\ChangeVehicleStatusService;

/**
 * Button + confirmation: decommission a vehicle in use, or put a decommissioned one back in use.
 * Used in the vehicles table (small, icon only) and in Vehicle info -> Basic info (with text).
 *
 * Needs the ACL permission assets.vehicles.status (checked again on the change).
 * After the change the vehicles table is refreshed and CHANGED_EVENT is dispatched (Vehicle info refreshes its list).
 */
class ChangeVehicleStatus extends LivewireController
{
    public const PERMISSION = 'assets.vehicles.status';

    public const CHANGED_EVENT = 'vehicle-status-changed';

    #[Locked]
    public int $vehicleId;

    /**TRUE = icon only (table), FALSE = button with text */
    #[Locked]
    public bool $small = TRUE;

    public function changeStatus(): void
    {
        $this->closeModal();
        if (!AclService::current()->can(self::PERMISSION)) {
            $this->showException(translator('You are not allowed to change the vehicle status!'));
            return;
        }

        $vehicle = CompanyVehicle::find($this->vehicleId);
        if ($vehicle === NULL) {
            $this->showException(translator('Vehicle not found!'));
            return;
        }

        $service = new ChangeVehicleStatusService($vehicle);
        $service = $vehicle->isActive() ? $service->deactivate() : $service->activate();
        $response = $service->getResponse();
        if (!$response['success']) {
            $this->showException($response['message']);
            return;
        }

        $this->refreshTable(VehiclesTable::class);
        $this->dispatch(self::CHANGED_EVENT, id: $this->vehicleId);
        $this->notifyMe($response['message']);
    }

    public function render()
    {
        return view('livewire.modules.assets.components.change-vehicle-status', [
            'vehicle'   => CompanyVehicle::find($this->vehicleId, ['id', 'car_plates', 'brand', 'model', 'active']),
            'canChange' => AclService::current()->can(self::PERMISSION),
        ]);
    }
}

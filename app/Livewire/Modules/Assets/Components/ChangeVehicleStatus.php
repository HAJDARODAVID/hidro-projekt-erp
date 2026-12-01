<?php

namespace App\Livewire\Modules\Assets\Components;

use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Services\Application\Acl\AclService;
use App\Services\Assets\Vehicles\ChangeVehicleStatusService;

/**
 * Confirmation: decommission a vehicle in use, or put a decommissioned one back in use.
 * Opened in the global modal (config/global-modal.php, key "change-vehicle-status", params: vehicleId)
 * by the status button in the Vehicle info header.
 *
 * The action is fixed when the modal opens ($decommission), so confirming does what the modal says even when the
 * status was changed elsewhere in the meantime.
 * Needs the ACL permission assets.vehicles.status (checked again on the change).
 * After the change CHANGED_EVENT is dispatched (Vehicle info refreshes its list and the button, Basic info its overview).
 */
class ChangeVehicleStatus extends LivewireController
{
    public const PERMISSION = 'assets.vehicles.status';

    public const CHANGED_EVENT = 'vehicle-status-changed';

    /**Params from the global modal: ['vehicleId' => int] */
    public array $params = [];

    #[Locked]
    public ?int $vehicleId = NULL;

    /**TRUE: decommission, FALSE: back in use. Set when the modal opens. */
    #[Locked]
    public bool $decommission = TRUE;

    public function mount(): void
    {
        $vehicle = CompanyVehicle::find((int) ($this->params['vehicleId'] ?? 0), ['id', 'active']);
        if ($vehicle === NULL) return;

        $this->vehicleId = $vehicle->id;
        $this->decommission = $vehicle->isActive();
    }

    public function changeStatus(): void
    {
        /**Nothing to fix in this modal: close it, an error is shown in the exception modal */
        $this->closeGlobalModal();
        if (!AclService::current()->can(self::PERMISSION)) {
            $this->showException(translator('You are not allowed to change the vehicle status!'));
            return;
        }

        $vehicle = $this->vehicleId ? CompanyVehicle::find($this->vehicleId) : NULL;
        if ($vehicle === NULL) {
            $this->showException(translator('Vehicle not found!'));
            return;
        }

        $service = new ChangeVehicleStatusService($vehicle);
        $service = $this->decommission ? $service->deactivate() : $service->activate();
        $response = $service->getResponse();
        if (!$response['success']) {
            $this->showException($response['message']);
            return;
        }

        $this->dispatch(self::CHANGED_EVENT, id: $this->vehicleId);
        $this->notifyMe($response['message']);
    }

    /**
     * Close the global modal without modifying its shared component.
     * The global modal already closes on Escape (see global-modal.blade.php).
     */
    private function closeGlobalModal(): void
    {
        $this->js("window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))");
    }

    public function render()
    {
        return view('livewire.modules.assets.components.change-vehicle-status', [
            'vehicle'   => $this->vehicleId ? CompanyVehicle::find($this->vehicleId, ['id', 'car_plates', 'brand', 'model', 'active']) : NULL,
            'canChange' => AclService::current()->can(self::PERMISSION),
        ]);
    }
}

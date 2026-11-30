<?php

namespace App\Livewire\Modules\Assets\Components;

use App\Livewire\LivewireController;
use App\Livewire\Modules\Assets\VehicleInfo;
use App\Services\Application\Acl\AclService;
use App\Services\Assets\Vehicles\CreateVehicleService;

/**
 * Assets: create a new company vehicle.
 * Opened in the global modal (config/global-modal.php, key "create-vehicle"), from Vehicles and Vehicle info.
 *
 * Needs the ACL permission assets.vehicles.create (checked again on create).
 * After the create the vehicles table is refreshed and VehicleInfo::CREATED_EVENT is dispatched
 * (Vehicle info selects the new vehicle).
 */
class CreateVehicleModal extends LivewireController
{
    public const PERMISSION = 'assets.vehicles.create';

    /**Params passed in from the global modal (see config/global-modal.php), none needed */
    public array $params = [];

    /**The form, field names of VehicleFields::FIELDS */
    public array $form = [
        'plates'          => '',
        'brand'           => '',
        'model'           => '',
        'valid_to'        => '',
        'dop'             => '',
        'purchase_price'  => '',
        'last_service_at' => '',
        'service_every'   => '',
    ];

    private function allowed(): bool
    {
        return AclService::current()->can(self::PERMISSION);
    }

    public function create()
    {
        if (!$this->allowed()) return $this->showException(translator('You are not allowed to create vehicles!'));

        $service = CreateVehicleService::init()->execute($this->form);
        $response = $service->getResponse();
        if (!$service->getResponseStatus()) return $this->showException($response['message']);

        $this->closeGlobalModal();
        $this->refreshTable(VehiclesTable::class);
        $this->dispatch(VehicleInfo::CREATED_EVENT, id: $response['data']->id);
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
        return view('livewire.modules.assets.components.create-vehicle-modal', [
            'allowed' => $this->allowed(),
        ]);
    }
}

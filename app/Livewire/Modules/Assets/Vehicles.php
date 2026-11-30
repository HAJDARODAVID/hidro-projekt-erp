<?php

namespace App\Livewire\Modules\Assets;

use App\Livewire\LivewireController;
use App\Services\Application\Acl\AclService;
use App\Livewire\Modules\Assets\Components\CreateVehicleModal;

/**
 * Assets -> Vehicles: the table of the company vehicles (fleet) and the "new vehicle" button.
 */
class Vehicles extends LivewireController
{
    public function render()
    {
        return view('livewire.modules.assets.vehicles', [
            'canCreate' => AclService::current()->can(CreateVehicleModal::PERMISSION),
        ]);
    }
}

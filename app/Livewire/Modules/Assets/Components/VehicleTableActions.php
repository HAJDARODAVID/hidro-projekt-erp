<?php

namespace App\Livewire\Modules\Assets\Components;

use App\Livewire\LivewireController;

/**
 * Actions of a row in the vehicles table (VehiclesTable): open the vehicle info, change the status.
 */
class VehicleTableActions extends LivewireController
{
    /** @var \App\Models\Assets\Vehicles\CompanyVehicle */
    public $row;

    public function render()
    {
        return view('livewire.modules.assets.components.vehicle-table-actions');
    }
}

<?php

namespace App\Livewire\Modules\Assets\Components;

use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use App\Services\Assets\Vehicles\GetVehicleMileageLogService;

/**
 * Assets -> Vehicle info -> Mileage log: the start / end km of the vehicle from the work day reports,
 * newest first, PAGE entries at a time ("show more"). Read only: the entries are made in the BDE / workday diary.
 */
class VehicleMileageLog extends LivewireController
{
    /**Entries shown at first, and added by "show more" */
    public const PAGE = 50;

    #[Locked]
    public $vehicleId;

    public int $limit = self::PAGE;

    public function showMore(): void
    {
        $this->limit += self::PAGE;
    }

    public function render()
    {
        return view('livewire.modules.assets.components.vehicle-mileage-log', [
            'log'        => GetVehicleMileageLogService::byVehicleId((int) $this->vehicleId, $this->limit)->execute()->getData(),
            'suspicious' => GetVehicleMileageLogService::SUSPICIOUS_KM_PER_DAY,
        ]);
    }
}

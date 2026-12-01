<?php

namespace App\Livewire\Modules\Assets\Components;

use Livewire\Attributes\On;
use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Services\Assets\Vehicles\GetVehicleRecordsService;
use App\Services\Assets\Vehicles\GetVehicleMileageLogService;

/**
 * Assets -> Vehicle info -> Fuel & costs: the figures and the costs of a year by category
 * (the amounts of the entries: fuel, service, deadlines, damage and fines the company pays). Read only.
 */
class VehicleCostsSummary extends LivewireController
{
    /**Years that can be picked, back from this one */
    public const YEARS_BACK = 4;

    #[Locked]
    public int $vehicleId;

    public int $year;

    public function mount()
    {
        $this->year = (int) now()->year;
    }

    public function updatedYear($value): void
    {
        $value = (int) $value;
        $this->year = ($value <= now()->year && $value >= now()->year - self::YEARS_BACK) ? $value : (int) now()->year;
    }

    /**An entry was saved / deleted: render() calculates again */
    #[On(VehicleRecords::CHANGED_EVENT)]
    public function refreshCosts(): void
    {
    }

    public function render()
    {
        $vehicle = CompanyVehicle::find($this->vehicleId);
        $costs = $vehicle ? GetVehicleRecordsService::costs($vehicle, $this->year) : ['categories' => [], 'total' => 0];
        $fuel = $vehicle ? GetVehicleRecordsService::fuel($vehicle, $this->year) : ['litres' => 0, 'amount' => 0, 'consumption' => NULL, 'fills' => 0];
        /**The km are known only for this year (the mileage log) */
        $distance = $this->year === (int) now()->year
            ? (int) (GetVehicleMileageLogService::byVehicleId($this->vehicleId, 1)->execute()->getData()['distanceThisYear'] ?? 0)
            : NULL;

        return view('livewire.modules.assets.components.vehicle-costs-summary', [
            'costs'    => $costs,
            'fuel'     => $fuel,
            'distance' => $distance,
            'norm'     => $vehicle?->consumption_norm,
            'years'    => range((int) now()->year, (int) now()->year - self::YEARS_BACK),
            'maxShare' => max(array_column($costs['categories'], 'share') ?: [0]),
        ]);
    }
}

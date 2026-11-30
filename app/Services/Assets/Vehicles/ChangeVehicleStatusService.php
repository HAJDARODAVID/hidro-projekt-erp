<?php

namespace App\Services\Assets\Vehicles;

use App\Services\BaseService;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Models\Assets\Vehicles\CompanyVehicleStatus;

/**
 * Class ChangeVehicleStatusService.
 * Takes a company vehicle out of use (decommission) or puts it back in use.
 * A decommissioned vehicle can no longer be picked in the workday diary / BDE, its mileage log stays.
 *
 * Usage: ChangeVehicleStatusService::byID(12)->deactivate()
 */
class ChangeVehicleStatusService extends BaseService
{
    /** @var CompanyVehicle|null */
    private $vehicle;

    public function __construct(?CompanyVehicle $vehicle)
    {
        $this->vehicle = $vehicle;
    }

    public static function byID(int $vehicleId): self
    {
        return new self(CompanyVehicle::find($vehicleId));
    }

    /**
     * Change the status to CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_INACTIVE (decommissioned).
     *
     * @return self
     */
    public function deactivate(): self
    {
        if ($this->vehicle === NULL) return $this->setErrorMessage(translator('Vehicle not found!'));

        return $this->setStatus(CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_INACTIVE, translator('Vehicle decommissioned'));
    }

    /**
     * Change the status to CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_ACTIVE (in use).
     * Not when another vehicle in use has the same plates.
     *
     * @return self
     */
    public function activate(): self
    {
        if ($this->vehicle === NULL) return $this->setErrorMessage(translator('Vehicle not found!'));
        if (VehicleFields::platesTaken($this->vehicle->car_plates, $this->vehicle->id)) {
            return $this->setErrorMessage(translator('A vehicle in use has these plates already!'));
        }

        return $this->setStatus(CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_ACTIVE, translator('Vehicle back in use'));
    }

    private function setStatus(int $status, string $message): self
    {
        try {
            $this->vehicle->active = $status;
            $this->vehicle->save();
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage($message . ': ' . $this->vehicle->car_plates, $this->vehicle);
    }
}

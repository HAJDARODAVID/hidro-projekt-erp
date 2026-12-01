<?php

namespace App\Services\Assets\Vehicles;

use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Models\Assets\Vehicles\CompanyVehicleStatus;

/**
 * Class GetVehicleInfoService.
 * The info of one company vehicle for Assets -> Vehicle info.
 *
 * Usage: $info = GetVehicleInfoService::byId(12);
 *        $info->exists();    // bool
 *        $info->form();      // the editable fields (VehicleFields) as the inputs show them
 *        $info->overview();  // read only: inventory number, status, current mileage, next service, registration
 */
class GetVehicleInfoService
{
    /** @var CompanyVehicle|null */
    private $vehicle;

    /** @var int|null */
    private $currentMileage = NULL;

    private function __construct(?CompanyVehicle $vehicle)
    {
        $this->vehicle = $vehicle;
        if ($vehicle) $this->currentMileage = GetVehicleCurrentMileageService::byVehicleId($vehicle->id);
    }

    public static function byId(int $vehicleId): self
    {
        return new self(CompanyVehicle::find($vehicleId));
    }

    public function exists(): bool
    {
        return $this->vehicle !== NULL;
    }

    public function vehicle(): ?CompanyVehicle
    {
        return $this->vehicle;
    }

    /**
     * The editable fields [field => value], dates as Y-m-d (date inputs).
     *
     * @return array
     */
    public function form(): array
    {
        if (!$this->vehicle) return [];

        $form = [];
        foreach (array_keys(VehicleFields::FIELDS) as $field) {
            $value = $this->vehicle->{VehicleFields::column($field)};
            $form[$field] = $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value;
        }
        return $form;
    }

    /**
     * Read only info of the vehicle.
     *
     * @return array
     */
    public function overview(): array
    {
        if (!$this->vehicle) return [];

        $status = CompanyVehicleStatus::setByStatus((int) $this->vehicle->active);
        return [
            'id'                   => $this->vehicle->id,
            'label'                => $this->vehicle->label(),
            'inventoryNumber'      => $this->vehicle->asset?->inventory_number,
            'active'               => $status->isActive(),
            'status'               => $status->description(),
            'avatarUrl'            => $this->vehicle->avatarUrl(),
            'hasAvatar'            => (bool) $this->vehicle->avatar,
            'currentMileage'       => $this->currentMileage,
            'nextServiceAt'        => $this->vehicle->nextServiceAt(),
            'kmToService'          => $this->vehicle->kmToService($this->currentMileage),
            'serviceStatus'        => $this->vehicle->serviceStatus($this->currentMileage),
            'validTo'              => $this->vehicle->valid_to,
            'registrationStatus'   => $this->vehicle->registrationStatus(),
            'registrationDaysLeft' => $this->vehicle->registrationDaysLeft(),
        ];
    }
}

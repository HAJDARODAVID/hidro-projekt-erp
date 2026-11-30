<?php

namespace App\Services\Assets\Vehicles;

use App\Services\BaseService;
use App\Models\Assets\Vehicles\CompanyVehicle;
use Illuminate\Support\Facades\Validator;

/**
 * Class UpdateVehicleInfoService.
 * Saves one field of a company vehicle (Assets -> Vehicle info -> Basic info), see VehicleFields::FIELDS.
 * The saved (normalized) value is returned in the data: ['field' => ..., 'value' => ...].
 *
 * Usage: (new UpdateVehicleInfoService($vehicleId))->updateField('service_every', '30.000')
 */
class UpdateVehicleInfoService extends BaseService
{
    /** @var CompanyVehicle|null */
    private $vehicle;

    public function __construct(int $vehicleId)
    {
        $this->vehicle = CompanyVehicle::find($vehicleId);
    }

    /**
     * Validate and save one field.
     *
     * @param string $field one of VehicleFields::FIELDS
     * @param mixed $value
     * @return self
     */
    public function updateField(string $field, $value): self
    {
        if ($this->vehicle === NULL) return $this->setErrorMessage(translator('Vehicle not found!'));
        if (!array_key_exists($field, VehicleFields::FIELDS)) return $this->setErrorMessage(translator('This field can not be changed!'));

        $value = VehicleFields::normalize($field, $value);

        $validator = Validator::make(
            [$field => $value],
            [$field => VehicleFields::rules($field, $this->vehicle->id)],
            [],
            [$field => translator(VehicleFields::label($field))]
        );
        if ($validator->fails()) return $this->setErrorMessage($validator->errors()->first($field));

        try {
            $this->vehicle->update([VehicleFields::column($field) => $value]);
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage(translator('Vehicle info saved!'), ['field' => $field, 'value' => $value]);
    }
}

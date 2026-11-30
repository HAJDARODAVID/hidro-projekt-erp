<?php

namespace App\Services\Assets\Vehicles;

use App\Services\BaseService;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Models\Assets\Vehicles\CompanyVehicleStatus;
use Illuminate\Support\Facades\Validator;

/**
 * Class CreateVehicleService.
 * Creates a new company vehicle (Assets -> "New vehicle"), in use.
 * The fields, normalization and rules are the ones of VehicleFields (the same as in Vehicle info -> Basic info).
 *
 * Usage: CreateVehicleService::init()->execute(['plates' => 'VŽ-123-AB', 'brand' => 'Peugeot', 'model' => 'Boxer', 'valid_to' => '2027-05-01'])
 */
class CreateVehicleService extends BaseService
{
    public static function init(): self
    {
        return new self();
    }

    /**
     * Validate and create the vehicle.
     *
     * @param array $values [field => value], see VehicleFields::FIELDS
     * @return self data: the new CompanyVehicle
     */
    public function execute(array $values): self
    {
        $clean = [];
        $rules = [];
        foreach (array_keys(VehicleFields::FIELDS) as $field) {
            $clean[$field] = VehicleFields::normalize($field, $values[$field] ?? NULL);
            $rules[$field] = VehicleFields::rules($field);
        }

        $validator = Validator::make($clean, $rules, [], VehicleFields::labels());
        if ($validator->fails()) return $this->setErrorMessage($validator->errors()->first());

        $attributes = ['active' => CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_ACTIVE];
        foreach ($clean as $field => $value) {
            $attributes[VehicleFields::column($field)] = $value;
        }

        try {
            $vehicle = CompanyVehicle::create($attributes);
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage(translator('Vehicle created!'), $vehicle);
    }
}

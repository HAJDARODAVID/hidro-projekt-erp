<?php

namespace App\Services\Assets\Vehicles;

use App\Models\Assets\Vehicles\VehicleMileage;

/**
 * Class GetVehicleCurrentMileageService.
 * The current mileage of the company vehicles: the end mileage of the newest mileage entry.
 * Not the highest one: old entries have typos (e.g. 2650850 km) that would win.
 * Same rule as the BDE (CompanyVanService::getLastMileage()).
 *
 * Usage: GetVehicleCurrentMileageService::byVehicleIds()      => [vehicle id => km] of all vehicles (one query)
 *        GetVehicleCurrentMileageService::byVehicleId(12)     => km or NULL
 */
class GetVehicleCurrentMileageService
{
    /**
     * @param array|null $vehicleIds NULL = all vehicles
     * @return array [vehicle id => km], vehicles without an entry are left out
     */
    public static function byVehicleIds(?array $vehicleIds = NULL): array
    {
        $newest = VehicleMileage::query()
            ->selectRaw('MAX(id)')
            ->whereNotNull('car_id')
            ->whereNotNull('end_mileage')
            ->when($vehicleIds !== NULL, fn ($query) => $query->whereIn('car_id', $vehicleIds))
            ->groupBy('car_id');

        return VehicleMileage::whereIn('id', $newest)
            ->pluck('end_mileage', 'car_id')
            ->map(fn ($km) => (int) $km)
            ->all();
    }

    public static function byVehicleId(int $vehicleId): ?int
    {
        return self::byVehicleIds([$vehicleId])[$vehicleId] ?? NULL;
    }
}

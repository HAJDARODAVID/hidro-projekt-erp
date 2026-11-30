<?php

namespace App\Services\Assets\CompanyAssets;

use App\Services\BaseService;
use App\Models\Assets\CompanyAsset;
use Illuminate\Support\Facades\DB;

/**
 * Class LinkVehiclesToAssetsService.
 * Every vehicle (company_cars) is the detail of one company asset: this creates the asset row
 * (category "vehicle") for each vehicle that has none yet, and links it (company_cars.asset_id).
 *
 * The asset row only gets the category: brand, model, purchase price, status and registration stay in company_cars
 * (see CompanyAsset). Safe to run any number of times, linked vehicles are skipped.
 *
 * Used by the installer (the existing vehicles), CreateVehicleService and the old "add vehicle" form.
 *
 * Usage: LinkVehiclesToAssetsService::init()->execute();        // all vehicles without an asset
 *        LinkVehiclesToAssetsService::init()->execute([12]);    // only these vehicles
 */
class LinkVehiclesToAssetsService extends BaseService
{
    public static function init(): self
    {
        return new self();
    }

    /**
     * @param array|null $vehicleIds NULL = all vehicles
     * @return self data: ['linked' => count]
     */
    public function execute(?array $vehicleIds = NULL): self
    {
        try {
            $linked = DB::transaction(function () use ($vehicleIds) {
                $vehicles = DB::table('company_cars')
                    ->whereNull('asset_id')
                    ->when($vehicleIds !== NULL, fn ($query) => $query->whereIn('id', $vehicleIds))
                    ->lockForUpdate()
                    ->pluck('id');

                foreach ($vehicles as $vehicleId) {
                    $asset = CompanyAsset::create(['category' => CompanyAsset::CATEGORY_VEHICLE]);
                    /**Query builder: linking is not a change of the vehicle, its updated_at stays */
                    DB::table('company_cars')->where('id', $vehicleId)->update(['asset_id' => $asset->id]);
                }
                return $vehicles->count();
            });
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage('Vehicles linked to assets: ' . $linked, ['linked' => $linked]);
    }
}

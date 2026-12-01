<?php

namespace App\Services\Assets\CompanyAssets;

use App\Services\BaseService;
use App\Models\Assets\CompanyAsset;
use Illuminate\Support\Facades\DB;

/**
 * Class AssignInventoryNumbersService.
 * Gives every asset without an inventory number its automatic number (InventoryNumberService, the company's rules).
 * Numbers that exist are never changed. Vehicles get theirs from the plates (company_cars); a vehicle without
 * plates is skipped and gets its number when this runs again after the plates are entered.
 *
 * Used by the installer (the vehicles that were linked before the automatic numbers). New assets get their
 * number when they are created (LinkVehiclesToAssetsService for the vehicles).
 *
 * Usage: AssignInventoryNumbersService::init()->execute()->getData();   // ['assigned' => [asset id => number], 'skipped' => [..]]
 */
class AssignInventoryNumbersService extends BaseService
{
    public static function init(): self
    {
        return new self();
    }

    public function execute(): self
    {
        $stats = ['assigned' => [], 'skipped' => []];
        try {
            DB::transaction(function () use (&$stats) {
                $assets = CompanyAsset::with('vehicle:id,asset_id,car_plates')
                    ->where(fn ($query) => $query->whereNull('inventory_number')->orWhere('inventory_number', ''))
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $numbers = InventoryNumberService::init();
                foreach ($assets as $asset) {
                    if (!isset($numbers->rules()[$asset->category])) {
                        $stats['skipped'][] = "asset #{$asset->id}: unknown category {$asset->category}";
                        continue;
                    }
                    $number = $numbers->next($asset->category, $asset->vehicle?->car_plates);
                    if ($number === NULL) {
                        $stats['skipped'][] = "asset #{$asset->id}: no plates";
                        continue;
                    }
                    /**Query builder: the number is not a change of the asset, its updated_at stays */
                    DB::table('company_assets')->where('id', $asset->id)->update(['inventory_number' => $number]);
                    $stats['assigned'][$asset->id] = $number;
                }
            });
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage('Inventory numbers assigned: ' . count($stats['assigned']), $stats);
    }
}

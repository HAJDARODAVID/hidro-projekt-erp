<?php

namespace App\Services\Assets\CompanyAssets;

use App\Services\BaseService;
use App\Models\Assets\CompanyAsset;

/**
 * Class RemoveExampleAssetsService.
 * The kill switch of the example data: deletes every example asset (company_assets.is_example = TRUE).
 * Real assets and the vehicles are not touched.
 *
 * Triggers: the "Remove example data" button on the register (super admins only)
 *           and `php artisan assets:remove-example-data`.
 * The example installer runs only once per environment, so a deploy doesn't bring the example data back.
 *
 * Usage: RemoveExampleAssetsService::count();                  // how many example assets there are
 *        RemoveExampleAssetsService::init()->execute();        // data: ['removed' => count]
 */
class RemoveExampleAssetsService extends BaseService
{
    public static function init(): self
    {
        return new self();
    }

    public static function count(): int
    {
        return CompanyAsset::example()->count();
    }

    public function execute(): self
    {
        try {
            $removed = CompanyAsset::example()->delete();
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage(translator('Example data removed') . ': ' . $removed, ['removed' => $removed]);
    }
}

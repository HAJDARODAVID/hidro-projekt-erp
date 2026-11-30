<?php

use Illuminate\Support\Facades\Log;
use App\Services\Assets\CompanyAssets\LinkVehiclesToAssetsService;

/**
 * Assets: every existing vehicle (company_cars) gets its company asset row (company_assets, category "vehicle")
 * and is linked by company_cars.asset_id (migration 2026_11_30_000002). Vehicles created later are linked
 * when they are created. Safe to run again: linked vehicles are skipped.
 */
return new class {

    public function getType(): string
    {
        return 'basic';
    }

    public function getData(): array
    {
        return [
            'key'   => 'link_vehicles_to_assets',
            'title' => 'Assets: link the vehicles (company_cars) to company_assets',
        ];
    }

    public function handle(): void
    {
        $service = LinkVehiclesToAssetsService::init()->execute();
        if (!$service->getResponseStatus()) {
            Log::error('✗ Linking the vehicles to the assets failed: ' . $service->getResponse()['message']);
            throw new \RuntimeException($service->getResponse()['message']);
        }
        Log::info('✓ ' . $service->getResponse()['message']);
    }
};

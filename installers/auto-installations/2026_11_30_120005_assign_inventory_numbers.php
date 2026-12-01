<?php

use Illuminate\Support\Facades\Log;
use App\Services\Assets\CompanyAssets\AssignInventoryNumbersService;

/**
 * Assets: every asset without an inventory number gets its automatic number (the company's rules,
 * customize/{company}/asset_inventory_numbers.json), e.g. the vehicles linked before the automatic numbers:
 * VŽ-482-TH => HP-VZ482TH. Numbers that exist are not changed. New assets get their number when they are created.
 */
return new class {

    public function getType(): string
    {
        return 'basic';
    }

    public function getData(): array
    {
        return [
            'key'   => 'assign_asset_inventory_numbers',
            'title' => 'Assets: automatic inventory numbers for the assets without one',
        ];
    }

    public function handle(): void
    {
        $service = AssignInventoryNumbersService::init()->execute();
        if (!$service->getResponseStatus()) {
            Log::error('✗ Assigning the inventory numbers failed: ' . $service->getResponse()['message']);
            throw new \RuntimeException($service->getResponse()['message']);
        }
        Log::info('✓ ' . $service->getResponse()['message'] . ' ' . json_encode($service->getData(), JSON_UNESCAPED_UNICODE));
    }
};

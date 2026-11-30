<?php

use Illuminate\Support\Facades\Log;
use App\Services\Assets\CompanyAssets\ImportExampleAssetsService;

/**
 * Assets: the EXAMPLE assets (database/examples/company_assets.json) into company_assets, marked is_example = 1,
 * so the register shows more than the vehicles until the real assets are entered.
 *
 * Runs once per environment, so after the kill switch removed them a deploy doesn't bring them back.
 * Kill switch: "Remove example data" on the register (super admins) or `php artisan assets:remove-example-data`.
 * When the example data is not needed any more anywhere, delete this file and the JSON file too.
 */
return new class {

    public function getType(): string
    {
        return 'basic';
    }

    public function getData(): array
    {
        return [
            'key'   => 'company_assets_example_data',
            'title' => 'Assets: example assets (is_example = 1)',
        ];
    }

    public function handle(): void
    {
        $service = ImportExampleAssetsService::init()->execute();
        if (!$service->getResponseStatus()) {
            Log::error('✗ Example assets failed: ' . $service->getResponse()['message']);
            throw new \RuntimeException($service->getResponse()['message']);
        }
        Log::info('✓ Example assets: ' . json_encode($service->getResponse()['data']));
    }
};

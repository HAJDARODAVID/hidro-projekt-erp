<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Assets\CompanyAssets\RemoveExampleAssetsService;

/**
 * Kill switch of the example assets: deletes every company asset marked is_example.
 * The same as the "Remove example data" button on the register (super admins).
 */
class RemoveExampleAssetsCommand extends Command
{
    protected $signature = 'assets:remove-example-data {--force : Do not ask for confirmation}';

    protected $description = 'Delete all the example company assets (company_assets.is_example = 1). Real assets and vehicles are not touched.';

    public function handle(): int
    {
        $count = RemoveExampleAssetsService::count();
        if ($count === 0) {
            $this->info('There is no example data.');
            return self::SUCCESS;
        }

        if (!$this->option('force') && !$this->confirm("Delete {$count} example assets? This can not be undone.")) {
            $this->line('Nothing deleted.');
            return self::SUCCESS;
        }

        $service = RemoveExampleAssetsService::init()->execute();
        if (!$service->getResponseStatus()) {
            $this->error($service->getResponse()['message']);
            return self::FAILURE;
        }

        $this->info('Example assets deleted: ' . $service->getResponse()['data']['removed']);
        return self::SUCCESS;
    }
}

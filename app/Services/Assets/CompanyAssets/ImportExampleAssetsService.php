<?php

namespace App\Services\Assets\CompanyAssets;

use App\Services\BaseService;
use App\Models\Assets\CompanyAsset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Class ImportExampleAssetsService.
 * Loads the example assets (EXAMPLE_DATA_FILE) into company_assets, marked is_example = TRUE,
 * so the register shows more than the vehicles until the real assets are entered.
 * Remove them with the kill switch (RemoveExampleAssetsService).
 *
 * Matched by inventory number, so running it again updates the example rows instead of adding them twice.
 * A real asset (is_example = FALSE) with the same inventory number is never touched.
 * Vehicles are not in the file: the register shows the real ones (company_cars).
 *
 * Usage: ImportExampleAssetsService::init()->execute()->getData()  // ['created' => .., 'updated' => .., 'skipped' => [..]]
 */
class ImportExampleAssetsService extends BaseService
{
    /**The example assets (relative to the project root) */
    public const EXAMPLE_DATA_FILE = 'database/examples/company_assets.json';

    /**Fields of the file that are columns of company_assets */
    private const FIELDS = [
        'inventory_number', 'category', 'name', 'brand', 'model', 'serial_number', 'status', 'location',
        'purchase_date', 'purchase_price', 'useful_life_years', 'inspection_type', 'next_inspection', 'note',
    ];

    public static function init(): self
    {
        return new self();
    }

    public function execute(): self
    {
        try {
            $content = json_decode(File::get(base_path(self::EXAMPLE_DATA_FILE)), TRUE, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $th) {
            return $this->setErrorMessage('The example assets could not be read: ' . $th->getMessage());
        }

        $stats = ['created' => 0, 'updated' => 0, 'skipped' => []];
        try {
            DB::transaction(function () use ($content, &$stats) {
                foreach ($content['assets'] ?? [] as $row) {
                    $number = $row['inventory_number'] ?? NULL;
                    $category = $row['category'] ?? NULL;
                    if (!$number || !array_key_exists($category, CompanyAsset::CATEGORIES) || $category === CompanyAsset::CATEGORY_VEHICLE) {
                        $stats['skipped'][] = ($number ?? '?') . ': no inventory number, unknown category or a vehicle';
                        continue;
                    }
                    if (!array_key_exists($row['status'] ?? NULL, CompanyAsset::STATUSES)) {
                        $stats['skipped'][] = $number . ': unknown status';
                        continue;
                    }

                    $asset = CompanyAsset::where('inventory_number', $number)->first();
                    if ($asset && !$asset->is_example) {
                        $stats['skipped'][] = $number . ': a real asset has this inventory number';
                        continue;
                    }

                    $values = array_intersect_key($row, array_flip(self::FIELDS)) + ['is_example' => TRUE];
                    if ($asset) {
                        $asset->update($values);
                        $stats['updated']++;
                    } else {
                        CompanyAsset::create($values);
                        $stats['created']++;
                    }
                }
            });
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage('Example assets imported', $stats);
    }
}

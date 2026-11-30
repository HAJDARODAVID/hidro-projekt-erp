<?php

namespace App\Services\Assets\CompanyAssets;

use App\Services\BaseService;
use App\Models\Assets\CompanyAsset;

/**
 * Class GetCompanyAssetsService.
 * The company assets register: Assets -> index (Livewire), from company_assets (with the vehicle details).
 *
 * Example assets (is_example) are included and marked, until the kill switch removes them (RemoveExampleAssetsService).
 * The filters run on the loaded assets; fine for a few hundred assets, move them into the query when there are more.
 *
 * Usage: $service = GetCompanyAssetsService::init()->filter('machinery', 'in-use', 'bager')->execute();
 *        $service->getResponseStatus();  // FALSE when the assets could not be read (getResponse()['message'])
 *        $service->getAssets();          // CompanyAssetDto[] (filtered)
 *        $service->getSummary();         // counts and values of the filtered assets
 *        $service->getCategoryCounts();  // per category, of all the assets
 *        $service->getExampleCount();    // how many of all the assets are example data
 */
class GetCompanyAssetsService extends BaseService
{
    private ?string $category = NULL;

    private ?string $status = NULL;

    private ?string $search = NULL;

    /** @var CompanyAssetDto[] all the assets */
    private array $all = [];

    /** @var CompanyAssetDto[] the assets that match the filters */
    private array $assets = [];

    public static function init(): self
    {
        return new self();
    }

    /**
     * Set the filters. Unknown categories / statuses and blank values mean "all".
     *
     * @param mixed $category key of CompanyAsset::CATEGORIES
     * @param mixed $status key of CompanyAsset::STATUSES
     * @param mixed $search inventory number, name, brand, model, serial number, plates, location or person
     * @return self
     */
    public function filter($category = NULL, $status = NULL, $search = NULL): self
    {
        $this->category = is_string($category) && array_key_exists($category, CompanyAsset::CATEGORIES) ? $category : NULL;
        $this->status = is_string($status) && array_key_exists($status, CompanyAsset::STATUSES) ? $status : NULL;
        $search = is_string($search) ? trim($search) : '';
        $this->search = $search === '' ? NULL : mb_substr($search, 0, 100);
        return $this;
    }

    /**
     * Load the assets and apply the filters.
     *
     * @return self
     */
    public function execute(): self
    {
        try {
            $this->all = $this->loadAssets();
        } catch (\Throwable $th) {
            return $this->setErrorMessage(translator('The company assets could not be read') . ': ' . $th->getMessage());
        }

        $this->assets = array_values(array_filter($this->all, fn (CompanyAssetDto $asset) => $this->matches($asset)));

        return $this->setSuccessTrue();
    }

    /**
     * @return CompanyAssetDto[] the assets that match the filters: by category, then inventory number
     */
    public function getAssets(): array
    {
        return $this->assets;
    }

    /**
     * Counts and values of the assets that match the filters.
     *
     * @return array
     */
    public function getSummary(): array
    {
        $inspection = fn (string $state) => count(array_filter($this->assets, fn (CompanyAssetDto $asset) => $asset->inspectionStatus() === $state));

        return [
            'count'                => count($this->assets),
            'in_use'               => count(array_filter($this->assets, fn (CompanyAssetDto $asset) => $asset->status === CompanyAsset::STATUS_IN_USE)),
            'purchase_value'       => round(array_sum(array_map(fn (CompanyAssetDto $asset) => $asset->purchasePrice, $this->assets)), 2),
            'book_value'           => round(array_sum(array_map(fn (CompanyAssetDto $asset) => $asset->bookValue(), $this->assets)), 2),
            'inspections_due_soon' => $inspection(CompanyAssetDto::STATUS_DUE_SOON),
            'inspections_expired'  => $inspection(CompanyAssetDto::STATUS_EXPIRED),
        ];
    }

    /**
     * Count and book value per category, of all the assets (not filtered).
     *
     * @return array [category => ['label' => ..., 'icon' => ..., 'count' => ..., 'book_value' => ...]]
     */
    public function getCategoryCounts(): array
    {
        $output = [];
        foreach (CompanyAsset::CATEGORIES as $key => [$label, $icon]) {
            $assets = array_filter($this->all, fn (CompanyAssetDto $asset) => $asset->category === $key);
            $output[$key] = [
                'label'      => $label,
                'icon'       => $icon,
                'count'      => count($assets),
                'book_value' => round(array_sum(array_map(fn (CompanyAssetDto $asset) => $asset->bookValue(), $assets)), 2),
            ];
        }
        return $output;
    }

    /**How many of all the assets (not filtered) are example data */
    public function getExampleCount(): int
    {
        return count(array_filter($this->all, fn (CompanyAssetDto $asset) => $asset->isExample));
    }

    /**
     * All the assets with their vehicle, worker and construction site (one query each).
     * Sorted by category (as CompanyAsset::CATEGORIES), then inventory number (without one last), then name.
     *
     * @return CompanyAssetDto[]
     */
    private function loadAssets(): array
    {
        $assets = CompanyAsset::query()
            ->with([
                'vehicle:id,asset_id,car_plates,brand,model,purchase_price,active,valid_to',
                'worker:id,firstName,lastName',
                'constructionSite:id,name',
            ])
            ->get()
            ->map(fn (CompanyAsset $asset) => CompanyAssetDto::fromModel($asset))
            ->all();

        $categoryOrder = array_flip(array_keys(CompanyAsset::CATEGORIES));
        usort($assets, fn (CompanyAssetDto $a, CompanyAssetDto $b) =>
            [$categoryOrder[$a->category] ?? 99, $a->inventoryNumber === NULL, $a->inventoryNumber, $a->plates ?? $a->name]
            <=>
            [$categoryOrder[$b->category] ?? 99, $b->inventoryNumber === NULL, $b->inventoryNumber, $b->plates ?? $b->name]);
        return $assets;
    }

    private function matches(CompanyAssetDto $asset): bool
    {
        if ($this->category !== NULL && $asset->category !== $this->category) return FALSE;
        if ($this->status !== NULL && $asset->status !== $this->status) return FALSE;
        if ($this->search === NULL) return TRUE;

        $haystack = [$asset->inventoryNumber, $asset->name, $asset->brand, $asset->model, $asset->serialNumber, $asset->plates, $asset->location, $asset->assignedTo];
        foreach ($haystack as $value) {
            if ($value !== NULL && mb_stripos($value, $this->search) !== FALSE) return TRUE;
        }
        return FALSE;
    }
}

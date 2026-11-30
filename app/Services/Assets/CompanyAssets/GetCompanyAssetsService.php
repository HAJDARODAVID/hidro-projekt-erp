<?php

namespace App\Services\Assets\CompanyAssets;

use App\Services\BaseService;
use Illuminate\Support\Facades\File;

/**
 * Class GetCompanyAssetsService.
 * The company assets register: Assets -> index (Livewire).
 *
 * EXAMPLE: the register is not in the database yet, the assets come from EXAMPLE_DATA_FILE.
 * To use real data, create a company_assets table with the same fields and change only loadAssets();
 * the filters, the summary and the module stay as they are.
 *
 * Usage: $service = GetCompanyAssetsService::init()->filter('machinery', 'in-use', 'bager')->execute();
 *        $service->getResponseStatus();  // FALSE when the assets could not be read (getResponse()['message'])
 *        $service->getAssets();          // CompanyAssetDto[] (filtered)
 *        $service->getSummary();         // counts and values of the filtered assets
 *        $service->getCategoryCounts();  // per category, of all the assets
 */
class GetCompanyAssetsService extends BaseService
{
    /**Where the example assets come from (relative to the project root) */
    public const EXAMPLE_DATA_FILE = 'database/examples/company_assets.json';

    public const STATUS_IN_USE         = 'in-use';
    public const STATUS_STORAGE        = 'storage';
    public const STATUS_SERVICE        = 'service';
    public const STATUS_DECOMMISSIONED = 'decommissioned';

    /**Category => [label, Bootstrap icon] */
    public const CATEGORIES = [
        'vehicle'   => ['Vehicles', 'truck'],
        'machinery' => ['Construction machinery', 'cone-striped'],
        'equipment' => ['Tools & equipment', 'tools'],
        'site'      => ['Site equipment', 'building'],
        'it'        => ['IT equipment', 'laptop'],
    ];

    /**Status => [label, Bootstrap color] */
    public const STATUSES = [
        self::STATUS_IN_USE         => ['In use', 'success'],
        self::STATUS_STORAGE        => ['In storage', 'secondary'],
        self::STATUS_SERVICE        => ['In service', 'warning'],
        self::STATUS_DECOMMISSIONED => ['Decommissioned', 'danger'],
    ];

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
     * @param mixed $category key of CATEGORIES
     * @param mixed $status key of STATUSES
     * @param mixed $search inventory number, name, brand, model, serial number, location or person
     * @return self
     */
    public function filter($category = NULL, $status = NULL, $search = NULL): self
    {
        $this->category = is_string($category) && array_key_exists($category, self::CATEGORIES) ? $category : NULL;
        $this->status = is_string($status) && array_key_exists($status, self::STATUSES) ? $status : NULL;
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
     * @return CompanyAssetDto[] the assets that match the filters, by inventory number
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
            'in_use'               => count(array_filter($this->assets, fn (CompanyAssetDto $asset) => $asset->status === self::STATUS_IN_USE)),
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
        foreach (self::CATEGORIES as $key => [$label, $icon]) {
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

    /**
     * The assets, by inventory number. EXAMPLE: from the example data file.
     *
     * @return CompanyAssetDto[]
     * @throws \Throwable when the file is missing or isn't valid JSON
     */
    private function loadAssets(): array
    {
        $content = json_decode(File::get(base_path(self::EXAMPLE_DATA_FILE)), TRUE, 512, JSON_THROW_ON_ERROR);

        $assets = array_map(fn (array $row) => CompanyAssetDto::fromArray($row), $content['assets'] ?? []);
        usort($assets, fn (CompanyAssetDto $a, CompanyAssetDto $b) => strcmp($a->inventoryNumber, $b->inventoryNumber));
        return $assets;
    }

    private function matches(CompanyAssetDto $asset): bool
    {
        if ($this->category !== NULL && $asset->category !== $this->category) return FALSE;
        if ($this->status !== NULL && $asset->status !== $this->status) return FALSE;
        if ($this->search === NULL) return TRUE;

        $haystack = [$asset->inventoryNumber, $asset->name, $asset->brand, $asset->model, $asset->serialNumber, $asset->location, $asset->assignedTo];
        foreach ($haystack as $value) {
            if ($value !== NULL && mb_stripos($value, $this->search) !== FALSE) return TRUE;
        }
        return FALSE;
    }
}

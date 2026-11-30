<?php

namespace App\Services\Assets\CompanyAssets;

use App\Services\BaseDTO;
use Illuminate\Support\Carbon;
use App\Models\Assets\CompanyAsset;
use App\Models\Assets\Vehicles\CompanyVehicleStatus;

/**
 * Class CompanyAssetDto.
 * One asset of the company assets register (GetCompanyAssetsService), built from a company_assets row.
 *
 * For a vehicle, brand, model, purchase price, status and the registration (= the inspection) come from its
 * company_cars row, which stays their master (see CompanyAsset); its plates are shown with the name.
 *
 * The book value (straight-line depreciation over the useful life) and the inspection status
 * (same states as the worker certificates: valid | due-soon | expired | no-expiry) are computed.
 */
class CompanyAssetDto extends BaseDTO
{
    /**Inspection due within this many days = "due soon" (as the worker certificates and the vehicles) */
    public const DUE_SOON_DAYS = 30;

    public const STATUS_VALID     = 'valid';
    public const STATUS_DUE_SOON  = 'due-soon';
    public const STATUS_EXPIRED   = 'expired';
    public const STATUS_NO_EXPIRY = 'no-expiry';

    public function __construct(
        public readonly int $id,
        public readonly ?string $inventoryNumber,
        public readonly string $name,
        public readonly string $category,
        public readonly ?string $brand,
        public readonly ?string $model,
        public readonly ?string $serialNumber,
        public readonly ?string $location,
        public readonly ?string $assignedTo,
        public readonly ?Carbon $purchaseDate,
        public readonly float $purchasePrice,
        public readonly ?int $usefulLifeYears,
        public readonly string $status,
        public readonly ?string $inspectionType,
        public readonly ?Carbon $nextInspection,
        public readonly ?string $note,
        public readonly bool $isExample = FALSE,
        public readonly ?int $vehicleId = NULL,
        public readonly ?string $plates = NULL,
    ) {}

    /**
     * From a company_assets row. Load the relations vehicle, worker and constructionSite first (one query each).
     *
     * @param CompanyAsset $asset
     * @return self
     */
    public static function fromModel(CompanyAsset $asset): self
    {
        $vehicle = $asset->vehicle;
        $date = fn ($value) => $value ? Carbon::parse($value)->startOfDay() : NULL;

        $brand = $vehicle?->brand ?? $asset->brand;
        $model = $vehicle?->model ?? $asset->model;
        $status = $vehicle
            ? (CompanyVehicleStatus::setByStatus((int) $vehicle->active)->isActive() ? CompanyAsset::STATUS_IN_USE : CompanyAsset::STATUS_DECOMMISSIONED)
            : ($asset->status ?? CompanyAsset::STATUS_IN_USE);

        return new self(
            id: $asset->id,
            inventoryNumber: $asset->inventory_number,
            name: $asset->name ?: (trim($brand . ' ' . $model) ?: '—'),
            category: $asset->category,
            brand: $brand,
            model: $model,
            serialNumber: $asset->serial_number,
            location: $asset->constructionSite?->name ?? $asset->location,
            assignedTo: $asset->worker?->full_name,
            purchaseDate: $date($asset->purchase_date),
            purchasePrice: (float) ($vehicle?->purchase_price ?? $asset->purchase_price ?? 0),
            usefulLifeYears: $asset->useful_life_years,
            status: $status,
            inspectionType: $vehicle ? 'Registration' : $asset->inspection_type,
            nextInspection: $date($vehicle ? $vehicle->valid_to : $asset->next_inspection),
            note: $asset->note,
            isExample: (bool) $asset->is_example,
            vehicleId: $vehicle?->id,
            plates: $vehicle?->car_plates,
        );
    }

    public function isDecommissioned(): bool
    {
        return $this->status === CompanyAsset::STATUS_DECOMMISSIONED;
    }

    /**"Kubota U27-4" */
    public function brandModel(): string
    {
        return trim($this->brand . ' ' . $this->model);
    }

    /**
     * Book value today: the purchase price less the straight-line depreciation over the useful life.
     * Decommissioned (written off) = 0, without a useful life = the purchase price.
     *
     * @param Carbon|null $today
     * @return float
     */
    public function bookValue(?Carbon $today = NULL): float
    {
        if ($this->isDecommissioned()) return 0.0;
        if (!$this->usefulLifeYears || $this->purchaseDate === NULL) return round($this->purchasePrice, 2);

        $today = ($today ?? now())->copy()->startOfDay();
        $years = max(0, $this->purchaseDate->diffInDays($today, FALSE)) / 365.25;
        $left = max(0, 1 - $years / $this->usefulLifeYears);
        return round($this->purchasePrice * $left, 2);
    }

    /**
     * Inspection status by next_inspection (today counts as still valid).
     * A decommissioned asset needs no inspection.
     *
     * @param Carbon|null $today
     * @return string
     */
    public function inspectionStatus(?Carbon $today = NULL): string
    {
        if ($this->nextInspection === NULL || $this->isDecommissioned()) return self::STATUS_NO_EXPIRY;

        $today = ($today ?? now())->copy()->startOfDay();
        if ($this->nextInspection->lt($today)) return self::STATUS_EXPIRED;
        if ($this->nextInspection->lte($today->copy()->addDays(self::DUE_SOON_DAYS))) return self::STATUS_DUE_SOON;
        return self::STATUS_VALID;
    }
}

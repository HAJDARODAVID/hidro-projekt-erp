<?php

namespace App\Services\Assets\CompanyAssets;

use App\Services\BaseDTO;
use Illuminate\Support\Carbon;

/**
 * Class CompanyAssetDto.
 * One asset of the company assets register (GetCompanyAssetsService).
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
        public readonly string $inventoryNumber,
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
    ) {}

    /**
     * From one row of the example data file (snake_case keys).
     *
     * @param array $row
     * @return self
     */
    public static function fromArray(array $row): self
    {
        $date = fn ($value) => $value ? Carbon::parse($value)->startOfDay() : NULL;

        return new self(
            id: (int) $row['id'],
            inventoryNumber: (string) $row['inventory_number'],
            name: (string) $row['name'],
            category: (string) $row['category'],
            brand: $row['brand'] ?? NULL,
            model: $row['model'] ?? NULL,
            serialNumber: $row['serial_number'] ?? NULL,
            location: $row['location'] ?? NULL,
            assignedTo: $row['assigned_to'] ?? NULL,
            purchaseDate: $date($row['purchase_date'] ?? NULL),
            purchasePrice: (float) ($row['purchase_price'] ?? 0),
            usefulLifeYears: isset($row['useful_life_years']) ? (int) $row['useful_life_years'] : NULL,
            status: (string) $row['status'],
            inspectionType: $row['inspection_type'] ?? NULL,
            nextInspection: $date($row['next_inspection'] ?? NULL),
            note: $row['note'] ?? NULL,
        );
    }

    public function isDecommissioned(): bool
    {
        return $this->status === GetCompanyAssetsService::STATUS_DECOMMISSIONED;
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

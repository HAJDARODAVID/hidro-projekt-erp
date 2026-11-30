<?php

namespace App\Models\Assets;

use App\Models\Employees\Worker;
use App\Models\Jobs\ConstructionSite;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Assets\Vehicles\CompanyVehicle;

/**
 * One asset of the company assets register (Assets -> index), every category.
 *
 * Type specific data is in a 1:1 detail table. Vehicles: company_cars (CompanyVehicle, company_cars.asset_id).
 * For a vehicle, company_cars stays the master of brand, model, purchase price, status and registration (the BDE and
 * the old fleet screens write there), so these columns stay empty on its asset row; the asset row holds what
 * company_cars doesn't have (inventory number, VIN, location, assignment, purchase date, useful life, note).
 *
 * is_example = example data (database/examples/company_assets.json), removed with the kill switch
 * (RemoveExampleAssetsService: the button on the register for super admins, or `php artisan assets:remove-example-data`).
 *
 * @property int $id
 * @property string|null $inventory_number
 * @property string $category
 * @property string|null $name
 * @property string|null $status
 * @property int|null $construction_site_id
 * @property int|null $worker_id
 * @property Carbon|null $purchase_date
 * @property float|null $purchase_price
 * @property int|null $useful_life_years
 * @property Carbon|null $next_inspection
 * @property array|null $custom_fields
 * @property bool $is_example
 */
class CompanyAsset extends Model
{
    public const CATEGORY_VEHICLE   = 'vehicle';
    public const CATEGORY_MACHINERY = 'machinery';
    public const CATEGORY_EQUIPMENT = 'equipment';
    public const CATEGORY_SITE      = 'site';
    public const CATEGORY_IT        = 'it';

    /**Category => [label, Bootstrap icon] */
    public const CATEGORIES = [
        self::CATEGORY_VEHICLE   => ['Vehicles', 'truck'],
        self::CATEGORY_MACHINERY => ['Construction machinery', 'cone-striped'],
        self::CATEGORY_EQUIPMENT => ['Tools & equipment', 'tools'],
        self::CATEGORY_SITE      => ['Site equipment', 'building'],
        self::CATEGORY_IT        => ['IT equipment', 'laptop'],
    ];

    public const STATUS_IN_USE         = 'in-use';
    public const STATUS_STORAGE        = 'storage';
    public const STATUS_SERVICE        = 'service';
    public const STATUS_DECOMMISSIONED = 'decommissioned';

    /**Status => [label, Bootstrap color] */
    public const STATUSES = [
        self::STATUS_IN_USE         => ['In use', 'success'],
        self::STATUS_STORAGE        => ['In storage', 'secondary'],
        self::STATUS_SERVICE        => ['In service', 'warning'],
        self::STATUS_DECOMMISSIONED => ['Decommissioned', 'danger'],
    ];

    protected $table = 'company_assets';

    protected $fillable = [
        'inventory_number',
        'category',
        'name',
        'brand',
        'model',
        'serial_number',
        'status',
        'location',
        'construction_site_id',
        'worker_id',
        'purchase_date',
        'purchase_price',
        'useful_life_years',
        'inspection_type',
        'next_inspection',
        'note',
        'custom_fields',
        'is_example',
    ];

    protected $casts = [
        'construction_site_id' => 'integer',
        'worker_id'            => 'integer',
        'purchase_date'        => 'date',
        'purchase_price'       => 'float',
        'useful_life_years'    => 'integer',
        'next_inspection'      => 'date',
        'custom_fields'        => 'array',
        'is_example'           => 'boolean',
    ];

    /**The vehicle details, when the asset is a vehicle */
    public function vehicle(): HasOne
    {
        return $this->hasOne(CompanyVehicle::class, 'asset_id');
    }

    /**The worker the asset is assigned to */
    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class, 'worker_id');
    }

    /**The construction site the asset is on */
    public function constructionSite(): BelongsTo
    {
        return $this->belongsTo(ConstructionSite::class, 'construction_site_id');
    }

    public function scopeExample(Builder $query): Builder
    {
        return $query->where('is_example', TRUE);
    }
}

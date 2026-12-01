<?php

namespace App\Models\Assets\Vehicles;

use Illuminate\Support\Carbon;
use App\Models\Assets\CompanyAsset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @property int $id
 * @property int|null $asset_id  company_assets
 * @property string $car_plates
 * @property string|null $brand
 * @property string|null $model
 * @property Carbon|null $dop  date of production
 * @property Carbon|null $valid_to  registration valid until
 * @property float|null $purchase_price
 * @property int $active  CompanyVehicleStatus
 * @property string|null $avatar  picture, in public/images/assets/cars
 * @property int|null $last_service_at  mileage of the last service (km)
 * @property int|null $service_every  service interval (km)
 */
class CompanyVehicle extends Model
{
    use HasFactory;

    /**Registration due within this many days = "due soon" (as the worker certificates) */
    public const DUE_SOON_DAYS = 30;

    /**Service due within this many km = "due soon" */
    public const SERVICE_DUE_SOON_KM = 1000;

    public const STATUS_VALID     = 'valid';
    public const STATUS_DUE_SOON  = 'due-soon';
    public const STATUS_EXPIRED   = 'expired';
    public const STATUS_NO_EXPIRY = 'no-expiry';

    /**Folder of the vehicle pictures (in public/) and the picture shown when a vehicle has none */
    public const AVATAR_FOLDER  = 'images/assets/cars';
    public const AVATAR_DEFAULT = 'car_default.png';

    protected $table = 'company_cars';

    protected $attributes = [
        'active' => CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_ACTIVE,
    ];

    protected $fillable = [
        'asset_id',
        'car_plates',
        'brand',
        'model',
        'dop',
        'valid_to',
        'purchase_price',
        'active',
        'avatar',
        'last_service_at',
        'service_every',
        // Vehicle info fields (VehicleFieldsConfigService::COLUMNS)
        'vin',
        'variant',
        'category',
        'body_type',
        'colour',
        'first_registration',
        'registration_doc_no',
        'owner',
        'registered_user',
        'gps_tracker',
        'fuel_type',
        'engine_cc',
        'power_kw',
        'emission_class',
        'co2',
        'gearbox',
        'drive',
        'gross_weight',
        'kerb_weight',
        'payload',
        'towing_braked',
        'towing_unbraked',
        'seats',
        'dimensions',
        'cargo_volume',
        'fuel_tank',
        'tyre_size',
        'extras',
        'responsible_id',
        'cost_centre',
        'allowed_drivers',
        'licence',
        'keys_info',
        'fuel_card',
        'toll_device',
        'last_service_date',
        'service_every_months',
        'consumption_norm',
        'supplier',
        'invoice_no',
        'financing',
        'lessor',
        'contract_no',
        'instalment',
        'financing_ends',
        'planned_replacement',
        'custom_fields',
    ];

    protected $casts = [
        'asset_id'        => 'integer',
        'dop'             => 'date',
        'valid_to'        => 'date',
        'purchase_price'  => 'float',
        'active'          => 'integer',
        'last_service_at' => 'integer',
        'service_every'   => 'integer',
        'first_registration'   => 'date',
        'last_service_date'    => 'date',
        'financing_ends'       => 'date',
        'engine_cc'            => 'integer',
        'power_kw'             => 'integer',
        'co2'                  => 'integer',
        'gross_weight'         => 'integer',
        'kerb_weight'          => 'integer',
        'payload'              => 'integer',
        'towing_braked'        => 'integer',
        'towing_unbraked'      => 'integer',
        'seats'                => 'integer',
        'cargo_volume'         => 'float',
        'fuel_tank'            => 'integer',
        'extras'               => 'array',
        'responsible_id'       => 'integer',
        'service_every_months' => 'integer',
        'consumption_norm'     => 'float',
        'instalment'           => 'float',
        'custom_fields'        => 'array',
    ];

    /**The company asset this vehicle is the detail of */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(CompanyAsset::class, 'asset_id');
    }

    /**The mileage entries of the vehicle (one per work day report) */
    public function mileage(): HasMany
    {
        return $this->hasMany(VehicleMileage::class, 'car_id');
    }

    /**The entries of the vehicle's lists: service history, deadlines, fuel, ... (VehicleFieldsConfigService::RECORDS) */
    public function records(): HasMany
    {
        return $this->hasMany(CompanyVehicleRecord::class, 'vehicle_id');
    }

    /**The responsible person (e.g. the fleet manager) */
    public function responsible(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Employees\Worker::class, 'responsible_id');
    }

    /**Only the vehicles in use */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_ACTIVE);
    }

    /**"VŽ-123-AB - Peugeot Boxer" */
    public function label(): string
    {
        return trim($this->car_plates . ' - ' . trim($this->brand . ' ' . $this->model), ' -');
    }

    public function isActive(): bool
    {
        return CompanyVehicleStatus::setByStatus((int) $this->active)->isActive();
    }

    /**URL of the vehicle picture, or of the default picture */
    public function avatarUrl(): string
    {
        return asset(self::AVATAR_FOLDER . '/' . ($this->avatar ?: self::AVATAR_DEFAULT));
    }

    /**
     * Registration status by valid_to (today counts as still valid).
     */
    public function registrationStatus(?Carbon $today = NULL): string
    {
        $today = ($today ?? now())->copy()->startOfDay();
        if ($this->valid_to === NULL) return self::STATUS_NO_EXPIRY;
        if ($this->valid_to->lt($today)) return self::STATUS_EXPIRED;
        if ($this->valid_to->lte($today->copy()->addDays(self::DUE_SOON_DAYS))) return self::STATUS_DUE_SOON;
        return self::STATUS_VALID;
    }

    /**Days until the registration expires (negative = overdue), NULL without a date */
    public function registrationDaysLeft(?Carbon $today = NULL): ?int
    {
        if ($this->valid_to === NULL) return NULL;
        return (int) ($today ?? now())->copy()->startOfDay()->diffInDays($this->valid_to, FALSE);
    }

    /**Mileage (km) of the next service, NULL when the last service or the interval is not set */
    public function nextServiceAt(): ?int
    {
        if ($this->last_service_at === NULL || !$this->service_every) return NULL;
        return $this->last_service_at + $this->service_every;
    }

    /**Km left until the next service (negative = overdue), NULL when it can't be told */
    public function kmToService(?int $currentMileage): ?int
    {
        $next = $this->nextServiceAt();
        if ($next === NULL || $currentMileage === NULL) return NULL;
        return $next - $currentMileage;
    }

    /**Date of the next service by the months (last_service_date + service_every_months), NULL when not set */
    public function nextServiceDate(): ?Carbon
    {
        if ($this->last_service_date === NULL || !$this->service_every_months) return NULL;
        return $this->last_service_date->copy()->addMonths($this->service_every_months);
    }

    /**
     * Service status by the current mileage of the vehicle and, when set, by the months since the last service:
     * whichever comes first.
     */
    public function serviceStatus(?int $currentMileage, ?Carbon $today = NULL): string
    {
        $statuses = [];

        $kmLeft = $this->kmToService($currentMileage);
        if ($kmLeft !== NULL) {
            $statuses[] = $kmLeft < 0 ? self::STATUS_EXPIRED : ($kmLeft <= self::SERVICE_DUE_SOON_KM ? self::STATUS_DUE_SOON : self::STATUS_VALID);
        }

        $nextDate = $this->nextServiceDate();
        if ($nextDate !== NULL) {
            $today = ($today ?? now())->copy()->startOfDay();
            $statuses[] = $nextDate->lt($today) ? self::STATUS_EXPIRED
                : ($nextDate->lte($today->copy()->addDays(self::DUE_SOON_DAYS)) ? self::STATUS_DUE_SOON : self::STATUS_VALID);
        }

        foreach ([self::STATUS_EXPIRED, self::STATUS_DUE_SOON, self::STATUS_VALID] as $status) {
            if (in_array($status, $statuses, TRUE)) return $status;
        }
        return self::STATUS_NO_EXPIRY;
    }

    /**
     * Due status of a date (the same rule as the registration): expired / due soon (DUE_SOON_DAYS) / valid.
     */
    public static function dueStatus(?Carbon $date, ?Carbon $today = NULL): string
    {
        if ($date === NULL) return self::STATUS_NO_EXPIRY;
        $today = ($today ?? now())->copy()->startOfDay();
        if ($date->lt($today)) return self::STATUS_EXPIRED;
        if ($date->lte($today->copy()->addDays(self::DUE_SOON_DAYS))) return self::STATUS_DUE_SOON;
        return self::STATUS_VALID;
    }
}

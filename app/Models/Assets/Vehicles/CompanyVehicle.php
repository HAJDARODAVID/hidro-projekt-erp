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
 * A company vehicle: Assets -> Vehicles. The old CompanyCarsModel uses the same table (company_cars).
 * Every vehicle is the detail of one company asset (asset_id, see CompanyAsset), linked by LinkVehiclesToAssetsService.
 *
 * The registration (valid_to) and the service (last_service_at + service_every, in km) have a due status
 * with the same states as the worker certificates (valid | due-soon | expired | no-expiry), so the same
 * badge is used to show them.
 *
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
    ];

    protected $casts = [
        'asset_id'        => 'integer',
        'dop'             => 'date',
        'valid_to'        => 'date',
        'purchase_price'  => 'float',
        'active'          => 'integer',
        'last_service_at' => 'integer',
        'service_every'   => 'integer',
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

    /**
     * Service status by the current mileage of the vehicle.
     */
    public function serviceStatus(?int $currentMileage): string
    {
        $kmLeft = $this->kmToService($currentMileage);
        if ($kmLeft === NULL) return self::STATUS_NO_EXPIRY;
        if ($kmLeft < 0) return self::STATUS_EXPIRED;
        if ($kmLeft <= self::SERVICE_DUE_SOON_KM) return self::STATUS_DUE_SOON;
        return self::STATUS_VALID;
    }
}

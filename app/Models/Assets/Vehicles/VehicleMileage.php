<?php

namespace App\Models\Assets\Vehicles;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Mileage of a company vehicle on one work day report (start and end km, entered in the BDE / workday diary).
 *
 * @property int $id
 * @property int|null $car_id
 * @property int|null $wdr_id  working_day_record
 * @property int|null $start_mileage
 * @property int|null $end_mileage
 */
class VehicleMileage extends Model
{
    use HasFactory;

    protected $table = 'company_cars_mileage';
    protected $fillable = [
        'car_id',
        'wdr_id',
        'start_mileage',
        'end_mileage'
    ];

    protected $casts = [
        'car_id'        => 'integer',
        'wdr_id'        => 'integer',
        'start_mileage' => 'integer',
        'end_mileage'   => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(CompanyVehicle::class, 'car_id');
    }
}

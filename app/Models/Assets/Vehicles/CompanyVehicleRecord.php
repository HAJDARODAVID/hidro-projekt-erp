<?php

namespace App\Models\Assets\Vehicles;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $vehicle_id
 * @property string $type
 * @property Carbon|null $date
 * @property Carbon|null $due_at
 * @property int|null $km
 * @property float|null $amount
 * @property string|null $state
 * @property array|null $data
 * @property int|null $created_by
 * @property int|null $updated_by
 */
class CompanyVehicleRecord extends Model
{
    /**Folder of the uploaded documents on the local disk (storage/app) */
    public const DOCUMENT_FOLDER = 'vehicle-documents';

    protected $table = 'company_vehicle_records';

    protected $fillable = ['vehicle_id', 'type', 'date', 'due_at', 'km', 'amount', 'state', 'data', 'created_by', 'updated_by'];

    protected $casts = [
        'vehicle_id' => 'integer',
        'date'       => 'date',
        'due_at'     => 'date',
        'km'         => 'integer',
        'amount'     => 'float',
        'data'       => 'array',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    protected static function booted(): void
    {
        /**The uploaded files go with the entry */
        static::deleted(function (self $record) {
            foreach ((array) $record->data as $value) {
                if (is_array($value) && isset($value['path'])) Storage::disk('local')->delete($value['path']);
            }
        });
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(CompanyVehicle::class, 'vehicle_id');
    }

    /**
     * The value of a field of the entry.
     *
     * @param string $field
     * @param array $definition the field's definition (VehicleFieldsConfigService::RECORDS), its "column" says where it is
     * @return mixed dates as Carbon
     */
    public function value(string $field, array $definition)
    {
        $column = $definition['column'] ?? NULL;
        return $column ? $this->{$column} : ($this->data[$field] ?? NULL);
    }
}

<?php

namespace App\Services\Assets\Vehicles;

use Illuminate\Support\Str;
use App\Services\BaseService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Services\Config\VehicleFieldsConfigService;
use App\Models\Assets\Vehicles\CompanyVehicleRecord;

/**
 * Class ManageVehicleRecordService.
 * Creates, changes and deletes the entries of the vehicle lists (VehicleFieldsConfigService::RECORDS):
 * service history, deadlines, documents, fuel, damage, fines, ...
 *
 * Only the lists / fields the company shows can be saved; every field is validated by its definition.
 * Values of fields the company hides stay as they were. A service entry with "resets the service interval"
 * becomes the last service of the vehicle (km + date) when it is the newest one.
 *
 * Usage: (new ManageVehicleRecordService())->save(16, 'fuel', NULL, ['date' => '2026-11-27', 'litres' => '68,4', 'amount' => '97,13']);
 *        (new ManageVehicleRecordService())->delete(16, 42);
 */
class ManageVehicleRecordService extends BaseService
{
    /**Limits of number fields of the lists: field => [min, max, integer]. Others: 0 .. 99999999, decimals */
    public const NUMBER_LIMITS = [
        'km'     => [0, 9999999, TRUE],
        'qty'    => [0, 9999, TRUE],
        'litres' => [0, 9999, FALSE],
        'tread'  => [0, 30, FALSE],
    ];

    /**Allowed files of a "file" field, max. size in KB */
    public const FILE_MIMES = 'pdf,jpg,jpeg,png,webp,heic,doc,docx,xls,xlsx';
    public const FILE_MAX_KB = 10240;

    /**
     * Create (recordId NULL) or change an entry.
     *
     * @param int $vehicleId
     * @param string $type a key of VehicleFieldsConfigService::RECORDS
     * @param int|null $recordId
     * @param array $values [field => value]; a file field: an UploadedFile (NULL = keep the file)
     * @return self data: the CompanyVehicleRecord
     */
    public function save(int $vehicleId, string $type, ?int $recordId, array $values): self
    {
        $vehicle = CompanyVehicle::find($vehicleId);
        if ($vehicle === NULL) return $this->setErrorMessage(translator('Vehicle not found!'));

        $definition = app(VehicleFieldsConfigService::class)->visibleRecord($type);
        if ($definition === NULL) return $this->setErrorMessage(translator('This list is not used by the company.'));

        $record = $recordId === NULL
            ? new CompanyVehicleRecord(['vehicle_id' => $vehicle->id, 'type' => $type])
            : CompanyVehicleRecord::where('vehicle_id', $vehicle->id)->where('type', $type)->find($recordId);
        if ($record === NULL) return $this->setErrorMessage(translator('The entry does not exist.'));

        $data = (array) $record->data;
        $columns = [];
        $files = [];
        foreach ($definition['fields'] as $field => $fieldDefinition) {
            $label = translator($fieldDefinition['label']);

            if ($fieldDefinition['type'] === 'file') {
                $file = $values[$field] ?? NULL;
                $hasFile = isset($data[$field]['path']);
                if (!$file instanceof UploadedFile) {
                    if ($fieldDefinition['required'] && !$hasFile) return $this->setErrorMessage("$label: " . translator('pick a file.'));
                    continue;
                }
                $validator = Validator::make([$field => $file], [$field => ['file', 'mimes:' . self::FILE_MIMES, 'max:' . self::FILE_MAX_KB]], [], [$field => $label]);
                if ($validator->fails()) return $this->setErrorMessage($validator->errors()->first($field));
                $files[$field] = $file;
                continue;
            }

            $value = $this->normalize($fieldDefinition, $field, $values[$field] ?? NULL);
            $stored = $record->exists ? $record->value($field, $fieldDefinition) : NULL;
            $error = $this->validate($fieldDefinition, $field, $value, $stored);
            if ($error !== NULL) return $this->setErrorMessage($error);

            if ($fieldDefinition['column']) $columns[$fieldDefinition['column']] = $value;
            else $data[$field] = $value;
        }

        try {
            DB::transaction(function () use ($record, $vehicle, $type, $definition, $columns, &$data, $files) {
                foreach ($files as $field => $file) {
                    $old = $data[$field]['path'] ?? NULL;
                    $data[$field] = $this->storeFile($vehicle->id, $file);
                    if ($old) DB::afterCommit(fn () => Storage::disk('local')->delete($old));
                }
                $record->fill($columns);
                $record->data = $data;
                if (!$record->exists) $record->created_by = Auth::id();
                $record->updated_by = Auth::id();
                $record->save();

                if ($type === 'service') $this->updateLastService($vehicle, $record, $definition);
            });
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage(translator('Saved') . ': ' . translator($definition['label']), $record->fresh());
    }

    /**
     * Delete an entry (and its files).
     */
    public function delete(int $vehicleId, int $recordId): self
    {
        $record = CompanyVehicleRecord::where('vehicle_id', $vehicleId)->find($recordId);
        if ($record === NULL) return $this->setErrorMessage(translator('The entry does not exist.'));

        try {
            $record->delete();
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }
        return $this->setSuccessMessage(translator('Entry deleted!'));
    }

    /**
     * A service entry that resets the interval becomes the last service of the vehicle,
     * unless the vehicle has a newer one already.
     */
    private function updateLastService(CompanyVehicle $vehicle, CompanyVehicleRecord $record, array $definition): void
    {
        if (!isset($definition['fields']['resetsInterval']) || empty($record->data['resetsInterval']) || $record->km === NULL) return;
        if ($vehicle->last_service_at !== NULL && $vehicle->last_service_at > $record->km) return;

        $vehicle->last_service_at = $record->km;
        $vehicle->last_service_date = $record->date;
        $vehicle->save();
    }

    /**
     * Save an uploaded file in DOCUMENT_FOLDER/{vehicle}/, under a random name.
     *
     * @return array ['path', 'name', 'size']
     */
    private function storeFile(int $vehicleId, UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $path = $file->storeAs(CompanyVehicleRecord::DOCUMENT_FOLDER . '/' . $vehicleId, Str::uuid() . '.' . $extension, 'local');
        if ($path === FALSE) throw new \RuntimeException(translator('The file could not be saved.'));

        return ['path' => $path, 'name' => Str::limit($file->getClientOriginalName(), 200, ''), 'size' => (int) $file->getSize()];
    }

    /**
     * Trim, blanks to NULL, numbers to numbers (12.500,50 too), dates to Y-m-d.
     */
    private function normalize(array $definition, string $field, $value)
    {
        if ($definition['type'] === 'switch') return filter_var($value, FILTER_VALIDATE_BOOLEAN);

        if (is_string($value)) $value = trim($value);
        if ($value === '' || $value === NULL) return NULL;

        switch ($definition['type']) {
            case 'number':
                $integer = self::NUMBER_LIMITS[$field][2] ?? ($definition['column'] === 'km');
                $value = VehicleFields::toNumber($value, (bool) $integer);
                return is_numeric($value) ? $value + 0 : $value;
            case 'date':
                $time = strtotime((string) $value);
                return $time === FALSE ? $value : date('Y-m-d', $time);
            case 'select':
                if (in_array($definition['options'], VehicleFieldsConfigService::DYNAMIC_OPTIONS, TRUE)) return ctype_digit((string) $value) ? (int) $value : $value;
                return (string) $value;
            default:
                return is_string($value) ? $value : (string) $value;
        }
    }

    /**
     * @param mixed $stored the value saved before (a removed option stays allowed)
     * @return string|null the error, NULL when valid
     */
    private function validate(array $definition, string $field, $value, $stored): ?string
    {
        $label = translator($definition['label']);
        if ($value === NULL) return $definition['required'] ? "$label: " . translator('this field is required.') : NULL;

        switch ($definition['type']) {
            case 'text':
                return mb_strlen((string) $value) > VehicleFieldsConfigService::TEXT_MAX_LENGTH
                    ? "$label: " . translator('max.') . ' ' . VehicleFieldsConfigService::TEXT_MAX_LENGTH . ' ' . translator('characters.') : NULL;
            case 'textarea':
                return mb_strlen((string) $value) > VehicleFieldsConfigService::TEXTAREA_MAX_LENGTH
                    ? "$label: " . translator('max.') . ' ' . VehicleFieldsConfigService::TEXTAREA_MAX_LENGTH . ' ' . translator('characters.') : NULL;
            case 'date':
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value)) return "$label: " . translator('enter a valid date.');
                $year = (int) substr((string) $value, 0, 4);
                return ($year < 1900 || $year > 2200) ? "$label: " . translator('enter a valid date.') : NULL;
            case 'number':
                [$min, $max, $integer] = self::NUMBER_LIMITS[$field] ?? ($definition['column'] === 'km' ? self::NUMBER_LIMITS['km'] : [0, 99999999, FALSE]);
                if (!is_numeric($value)) return "$label: " . translator('enter a number.');
                if ($integer && floor((float) $value) != (float) $value) return "$label: " . translator('enter a whole number.');
                if ($value < $min) return "$label: " . translator('min.') . " $min.";
                if ($value > $max) return "$label: " . translator('max.') . " $max.";
                return NULL;
            case 'select':
                if ($stored instanceof \DateTimeInterface) $stored = $stored->format('Y-m-d');
                if ($stored !== NULL && (string) $value === (string) $stored) return NULL;
                return VehicleFieldOptions::isValid($definition['options'], $value) ? NULL : "$label: " . translator('select one of the options.');
            default:
                return NULL;
        }
    }
}

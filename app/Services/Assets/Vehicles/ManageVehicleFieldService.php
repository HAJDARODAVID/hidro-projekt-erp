<?php

namespace App\Services\Assets\Vehicles;

use Illuminate\Support\Carbon;
use App\Services\BaseService;
use App\Models\Assets\CompanyAsset;
use Illuminate\Support\Facades\DB;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Services\Config\VehicleFieldsConfigService;
use App\Services\Assets\CompanyAssets\LinkVehiclesToAssetsService;

/**
 * Class ManageVehicleFieldService.
 * Reads and saves the fields of Assets -> Vehicle info (VehicleFieldsConfigService::CATALOG + the company's own fields).
 *
 * A field can only be changed when the company's customization shows it, and is validated by its type and
 * definition: required, the options of a select / checks (workers / sites: an existing one), the number limits.
 * The fields of the "new vehicle" modal (plates, brand, model, registration, ...) keep their own rules
 * (VehicleFields, e.g. plates of another vehicle in use are refused, 12.500,50 is a valid price).
 *
 * Usage: ManageVehicleFieldService::form(16);                                 // [field => value] for the form
 *        (new ManageVehicleFieldService())->updateField(16, 'fuelType', 'Diesel');
 */
class ManageVehicleFieldService extends BaseService
{
    /**
     * The values of the visible fields of a vehicle, as the form needs them.
     *
     * @param int $vehicleId
     * @return array|null NULL when the vehicle doesn't exist
     */
    public static function form(int $vehicleId): ?array
    {
        $vehicle = CompanyVehicle::with('asset')->find($vehicleId);
        if ($vehicle === NULL) return NULL;

        $values = [];
        foreach (app(VehicleFieldsConfigService::class)->visibleFields() as $field => $definition) {
            $values[$field] = self::formValue($definition, self::stored($vehicle, $field, $definition));
        }
        return $values;
    }

    /**
     * The saved value of a field (raw, as in the database).
     */
    public static function stored(CompanyVehicle $vehicle, string $field, array $definition)
    {
        if ($definition['custom']) return $vehicle->custom_fields[$field] ?? NULL;
        [$table, $column] = VehicleFieldsConfigService::COLUMNS[$field];
        return $table === 'asset' ? $vehicle->asset?->{$column} : $vehicle->{$column};
    }

    /**
     * A saved value as the form shows it: dates Y-m-d, checks a list, a switch TRUE / FALSE, a select a string.
     */
    public static function formValue(array $definition, $value)
    {
        if ($value instanceof \DateTimeInterface) return $value->format('Y-m-d');
        return match ($definition['type']) {
            'switch' => (bool) $value,
            'checks' => is_array($value) ? array_values($value) : [],
            'select' => $value === NULL ? '' : (string) $value,
            'number' => $value === NULL ? NULL : $value + 0,
            default  => $value,
        };
    }

    /**
     * A saved value as the overview / the preview shows it (the name of a worker / site, dates d.m.Y, ...).
     */
    public static function displayValue(array $definition, $value): ?string
    {
        if ($value === NULL || $value === '' || $value === []) return NULL;
        if ($value instanceof \DateTimeInterface) return $value->format('d.m.Y');
        return match ($definition['type']) {
            'select' => VehicleFieldOptions::label($definition['options'], $value),
            'checks' => implode(', ', (array) $value),
            'switch' => $value ? translator('Yes') : translator('No'),
            'date'   => strtotime((string) $value) ? date('d.m.Y', strtotime((string) $value)) : (string) $value,
            'number' => self::isMoney($definition) ? self::formatMoney($value) : self::formatNumber($value),
            default  => (string) $value,
        };
    }

    /**A money field: its label has [€] (or it is the amount of a list) */
    public static function isMoney(array $definition): bool
    {
        return str_contains((string) $definition['label'], '€') || ($definition['column'] ?? NULL) === 'amount';
    }

    /**12500.5 => "12.500,50" */
    public static function formatMoney($value): string
    {
        return number_format((float) $value, 2, ',', '.');
    }

    /**12500.5 => "12.500,5", 7180 => "7.180" (the Croatian way, as number_format in the views) */
    public static function formatNumber($value): string
    {
        $value = (float) $value;
        $decimals = floor($value) == $value ? 0 : (round($value, 1) == $value ? 1 : 2);
        return number_format($value, $decimals, ',', '.');
    }

    /**
     * Validate and save one field.
     *
     * @param int $vehicleId
     * @param string $field catalog field or own field of the company
     * @param mixed $value
     * @return self data: ['field' => ..., 'value' => the saved value as the form needs it]
     */
    public function updateField(int $vehicleId, string $field, $value): self
    {
        $vehicle = CompanyVehicle::with('asset')->find($vehicleId);
        if ($vehicle === NULL) return $this->setErrorMessage(translator('Vehicle not found!'));

        $definition = app(VehicleFieldsConfigService::class)->visibleFields()[$field] ?? NULL;
        if ($definition === NULL) return $this->setErrorMessage(translator('This field is not used by the company and can not be changed.'));

        $label = translator($definition['label']);

        /**The fields of the "new vehicle" modal: VehicleFields rules */
        if (isset(VehicleFieldsConfigService::LEGACY_FIELDS[$field])) {
            $legacyField = VehicleFieldsConfigService::LEGACY_FIELDS[$field];
            if ($definition['required'] && VehicleFields::normalize($legacyField, $value) === NULL) return $this->setErrorMessage("$label: " . translator('this field is required.'));

            $service = (new UpdateVehicleInfoService($vehicleId))->updateField($legacyField, $value);
            if (!$service->getResponseStatus()) return $this->setErrorMessage($service->getResponse()['message']);
            $saved = $service->getResponse()['data']['value'];
            return $this->setSuccessMessage(translator('Vehicle info saved!'), ['field' => $field, 'value' => self::formValue($definition, $saved)]);
        }

        $value = $this->normalize($definition, $field, $value);
        $error = $this->validate($vehicle, $definition, $field, $value);
        if ($error !== NULL) return $this->setErrorMessage($error);

        try {
            DB::transaction(function () use ($vehicle, $definition, $field, $value) {
                if ($definition['custom']) {
                    $custom = $vehicle->custom_fields ?? [];
                    $custom[$field] = $value;
                    $vehicle->custom_fields = $custom;
                    $vehicle->save();
                    return;
                }
                [$table, $column] = VehicleFieldsConfigService::COLUMNS[$field];
                if ($table === 'asset') {
                    $asset = $this->asset($vehicle);
                    $asset->{$column} = $value;
                    $asset->save();
                } else {
                    $vehicle->{$column} = $value;
                    $vehicle->save();
                }
            });
        } catch (\Throwable $th) {
            return $this->setErrorMessage($th->getMessage());
        }

        return $this->setSuccessMessage(translator('Vehicle info saved!'), ['field' => $field, 'value' => self::formValue($definition, $value)]);
    }

    /**The vehicle's company asset; a vehicle without one gets it now (LinkVehiclesToAssetsService) */
    private function asset(CompanyVehicle $vehicle): CompanyAsset
    {
        if ($vehicle->asset === NULL) {
            LinkVehiclesToAssetsService::init()->execute([$vehicle->id]);
            $vehicle->load('asset');
        }
        if ($vehicle->asset === NULL) throw new \RuntimeException(translator('The vehicle has no entry in the asset register.'));
        return $vehicle->asset;
    }

    /**
     * Trim, blanks to NULL, numbers to numbers (12.500,50 too), dates to Y-m-d, checks to a clean list.
     */
    private function normalize(array $definition, string $field, $value)
    {
        switch ($definition['type']) {
            case 'switch':
                return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            case 'checks':
                return array_values(array_unique(array_filter((array) $value, fn ($item) => $item !== '' && $item !== NULL && $item !== FALSE)));
            case 'number':
                if (is_string($value)) $value = trim($value);
                if ($value === '' || $value === NULL) return NULL;
                [, , $integer] = VehicleFieldsConfigService::NUMBER_LIMITS[$field] ?? [NULL, NULL, FALSE];
                $value = VehicleFields::toNumber($value, (bool) $integer);
                return is_numeric($value) ? $value + 0 : $value;
            case 'date':
                if (is_string($value)) $value = trim($value);
                if ($value === '' || $value === NULL) return NULL;
                $time = strtotime((string) $value);
                return $time === FALSE ? $value : date('Y-m-d', $time);
            default:
                if (is_string($value)) $value = trim(preg_replace('/[ \t]+/u', ' ', $value));
                if ($value === '' || $value === NULL) return NULL;
                if ($field === 'vin') $value = str_replace(' ', '', mb_strtoupper((string) $value));
                /**Workers / sites are saved as their ID */
                if ($definition['type'] === 'select' && in_array($definition['options'], VehicleFieldsConfigService::DYNAMIC_OPTIONS, TRUE)) {
                    return ctype_digit((string) $value) ? (int) $value : $value;
                }
                return $value;
        }
    }

    /**
     * @return string|null the error, NULL when valid
     */
    private function validate(CompanyVehicle $vehicle, array $definition, string $field, $value): ?string
    {
        $label = translator($definition['label']);
        $empty = $value === NULL || $value === [];
        if ($definition['required'] && $empty) return "$label: " . translator('this field is required.');
        if ($empty) return NULL;

        switch ($definition['type']) {
            case 'text':
                $limit = VehicleFieldsConfigService::TEXT_LIMITS[$field] ?? VehicleFieldsConfigService::TEXT_MAX_LENGTH;
                if ($field === 'vin' && !preg_match('/^[A-HJ-NPR-Z0-9]{11,17}$/', (string) $value)) return "$label: " . translator('11 to 17 letters and digits (no I, O, Q).');
                return mb_strlen((string) $value) > $limit ? "$label: " . translator('max.') . " $limit " . translator('characters.') : NULL;

            case 'textarea':
                return mb_strlen((string) $value) > VehicleFieldsConfigService::TEXTAREA_MAX_LENGTH
                    ? "$label: " . translator('max.') . ' ' . VehicleFieldsConfigService::TEXTAREA_MAX_LENGTH . ' ' . translator('characters.') : NULL;

            case 'date':
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value)) return "$label: " . translator('enter a valid date.');
                $year = (int) substr((string) $value, 0, 4);
                return ($year < 1900 || $year > 2200) ? "$label: " . translator('enter a valid date.') : NULL;

            case 'number':
                [$min, $max, $integer] = VehicleFieldsConfigService::NUMBER_LIMITS[$field] ?? [0, 99999999, FALSE];
                if (!is_numeric($value)) return "$label: " . translator('enter a number.');
                if ($integer && floor((float) $value) != (float) $value) return "$label: " . translator('enter a whole number.');
                if ($value < $min) return "$label: " . translator('min.') . " $min.";
                if ($value > $max) return "$label: " . translator('max.') . " $max.";
                return NULL;

            case 'select':
                /**The saved value stays allowed, even if the company removed the option since */
                if ((string) $value === (string) self::stored($vehicle, $field, $definition)) return NULL;
                return VehicleFieldOptions::isValid($definition['options'], $value) ? NULL : "$label: " . translator('select one of the options.');

            case 'checks':
                $unknown = array_diff($value, (array) $definition['options'], (array) self::stored($vehicle, $field, $definition));
                return empty($unknown) ? NULL : "$label: " . translator('unknown option') . ' "' . reset($unknown) . '".';

            default:
                return NULL;
        }
    }
}

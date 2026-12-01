<?php

namespace App\Services\Assets\Vehicles;

use App\Models\Assets\Vehicles\CompanyVehicle;

/**
 * Class VehicleFields.
 * The editable fields of a company vehicle, shared by CreateVehicleService (new vehicle modal) and
 * UpdateVehicleInfoService (Vehicle info -> Basic info), so a value accepted on create can be changed later.
 *
 * Usage: VehicleFields::normalize('plates', ' vž-123-ab ') => 'VŽ-123-AB'
 */
class VehicleFields
{
    /**Form field => [column in company_cars, label] */
    public const FIELDS = [
        'plates'          => ['car_plates', 'Plates'],
        'brand'           => ['brand', 'Brand'],
        'model'           => ['model', 'Model'],
        'valid_to'        => ['valid_to', 'Registration valid until'],
        'dop'             => ['dop', 'Date of production'],
        'purchase_price'  => ['purchase_price', 'Purchase price'],
        'last_service_at' => ['last_service_at', 'Last service at (km)'],
        'service_every'   => ['service_every', 'Service every (km)'],
    ];

    public static function column(string $field): string
    {
        return self::FIELDS[$field][0];
    }

    public static function label(string $field): string
    {
        return self::FIELDS[$field][1] ?? $field;
    }

    /**[field => translated label], for the validation messages */
    public static function labels(): array
    {
        return array_map(fn ($field) => translator($field[1]), self::FIELDS);
    }

    /**
     * Trim, blanks to NULL; plates uppercase with single spaces, numbers without thousand separators.
     * Prices may be written the Croatian way (12.500,50).
     *
     * @param string $field
     * @param mixed $value
     * @return mixed
     */
    public static function normalize(string $field, $value)
    {
        if (is_string($value)) $value = trim($value);
        if ($value === '' || $value === NULL) return NULL;

        return match ($field) {
            'plates'                           => mb_strtoupper(preg_replace('/\s+/u', ' ', (string) $value)),
            'purchase_price'                   => self::toDecimal($value),
            'last_service_at', 'service_every' => self::toInteger($value),
            default                            => $value,
        };
    }

    /**
     * Validation rules of a field.
     *
     * @param string $field
     * @param int|null $vehicleId the vehicle being changed (excluded from the "plates taken" check)
     * @return array
     */
    public static function rules(string $field, ?int $vehicleId = NULL): array
    {
        return match ($field) {
            'plates'          => ['required', 'string', 'max:20', function ($attribute, $value, $fail) use ($vehicleId) {
                if (self::platesTaken($value, $vehicleId)) $fail(translator('A vehicle in use has these plates already!'));
            }],
            'brand', 'model'  => ['required', 'string', 'max:255'],
            'valid_to'        => ['required', 'date'],
            'dop'             => ['nullable', 'date', 'before_or_equal:today'],
            'purchase_price'  => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'last_service_at' => ['nullable', 'integer', 'min:0', 'max:9999999'],
            'service_every'   => ['nullable', 'integer', 'min:1', 'max:500000'],
            default           => ['prohibited'],
        };
    }

    /**
     * Is there another vehicle in use with the same plates? "VŽ-123-AB", "VŽ 123 AB" and "vž123ab" are the same.
     *
     * @param string|null $plates
     * @param int|null $exceptVehicleId
     * @return bool
     */
    public static function platesTaken(?string $plates, ?int $exceptVehicleId = NULL): bool
    {
        $key = self::platesKey($plates);
        if ($key === '') return FALSE;

        return CompanyVehicle::active()
            ->when($exceptVehicleId !== NULL, fn ($query) => $query->whereKeyNot($exceptVehicleId))
            ->whereRaw("REPLACE(REPLACE(UPPER(car_plates), ' ', ''), '-', '') = ?", [$key])
            ->exists();
    }

    /**Plates without spaces and dashes, uppercase: the key two plates are compared by */
    public static function platesKey(?string $plates): string
    {
        return str_replace([' ', '-'], '', mb_strtoupper(trim((string) $plates)));
    }

    /**"12.500,50" / "12500.50" / "12 500" => 12500.5; anything else is returned as it is (and fails the validation) */
    public static function toDecimal($value)
    {
        if (!is_string($value)) return $value;
        $clean = str_replace(' ', '', $value);
        if (str_contains($clean, ',')) $clean = str_replace(',', '.', str_replace('.', '', $clean));
        return is_numeric($clean) ? round((float) $clean, 2) : $value;
    }

    /**"125.000" / "125 000" / "125,000" => 125000; anything else is returned as it is (and fails the validation) */
    public static function toInteger($value)
    {
        if (!is_string($value)) return $value;
        $clean = str_replace([' ', '.', ','], '', $value);
        return ctype_digit($clean) ? (int) $clean : $value;
    }

    /**
     * A number typed the Croatian way, for the Vehicle info fields and lists:
     * whole numbers "125.000" / "125 000" => 125000 ("1,5" stays a decimal and fails "whole number"),
     * decimals as toDecimal(). Anything else is returned as it is (and fails the validation).
     */
    public static function toNumber($value, bool $integer)
    {
        if (!is_string($value)) return $value;
        if (!$integer) return self::toDecimal($value);
        $clean = str_replace(',', '.', str_replace([' ', '.'], '', $value));
        return is_numeric($clean) ? $clean + 0 : $value;
    }
}

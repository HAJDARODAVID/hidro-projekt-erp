<?php

namespace App\Services\Assets\Vehicles;

use App\Models\Employees\Worker;
use App\Models\ConstructionSiteModel;
use App\Models\Employees\WorkerStatus;

/**
 * Class VehicleFieldOptions.
 * The options of a select field of Vehicle info (VehicleFieldsConfigService): a company list, or the workers /
 * construction sites from the database ("workers" / "sites", saved as their ID).
 *
 * Usage: VehicleFieldOptions::forSelect('workers', [12]);   // [id => name], employed workers + worker 12
 *        VehicleFieldOptions::label('sites', 4);            // "Građevinski fakultet- Palir"
 */
class VehicleFieldOptions
{
    /**Per request: the names of the workers / sites already read, [kind => [id => name]] */
    private static array $names = [];

    /**
     * Options of a field as [value => label].
     *
     * @param array|string|null $options a list, or "workers" / "sites"
     * @param array $include IDs that are always listed (the saved value, even if the worker left / the site ended)
     * @return array
     */
    public static function forSelect($options, array $include = []): array
    {
        if ($options === 'workers') return self::workers($include);
        if ($options === 'sites') return self::sites($include);
        return is_array($options) ? array_combine(array_map('strval', $options), $options) : [];
    }

    /**Is the value one of the options (a dynamic one: an existing worker / site)? */
    public static function isValid($options, $value): bool
    {
        if ($options === 'workers') return Worker::whereKey((int) $value)->exists();
        if ($options === 'sites') return ConstructionSiteModel::whereKey((int) $value)->exists();
        return is_array($options) && in_array((string) $value, array_map('strval', $options), TRUE);
    }

    /**The label of a saved value: the name of the worker / site, the value itself for a list */
    public static function label($options, $value): ?string
    {
        if ($value === NULL || $value === '') return NULL;
        if (!in_array($options, ['workers', 'sites'], TRUE)) return (string) $value;
        return self::names($options, [(int) $value])[(int) $value] ?? ('#' . $value);
    }

    /**
     * Names of workers / sites by ID, read once per request.
     *
     * @param string $kind workers | sites
     * @param array $ids
     * @return array [id => name]
     */
    public static function names(string $kind, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $missing = array_diff($ids, array_keys(self::$names[$kind] ?? []));
        if (!empty($missing)) {
            $found = $kind === 'workers'
                ? Worker::whereIn('id', $missing)->get(['id', 'firstName', 'lastName'])->mapWithKeys(fn ($worker) => [$worker->id => $worker->fullName])->all()
                : ConstructionSiteModel::whereIn('id', $missing)->pluck('name', 'id')->all();
            self::$names[$kind] = (self::$names[$kind] ?? []) + $found;
        }
        return array_intersect_key(self::$names[$kind] ?? [], array_flip($ids));
    }

    /**Employed workers (+ $include), by name */
    private static function workers(array $include): array
    {
        $workers = Worker::query()
            ->where(fn ($query) => $query->whereIn('status', WorkerStatus::init()->areEmployed())->orWhereIn('id', array_map('intval', $include)))
            ->orderBy('lastName')->orderBy('firstName')
            ->get(['id', 'firstName', 'lastName']);
        return $workers->mapWithKeys(fn ($worker) => [(string) $worker->id => $worker->fullName])->all();
    }

    /**Contracted and active construction sites (+ $include), newest first */
    private static function sites(array $include): array
    {
        return ConstructionSiteModel::query()
            ->where(fn ($query) => $query->whereIn('status', [ConstructionSiteModel::CONSTRUCTION_STATUS_ACTIVE, ConstructionSiteModel::CONSTRUCTION_STATUS_INITIALIZED])
                ->orWhereIn('id', array_map('intval', $include)))
            ->orderByDesc('id')
            ->pluck('name', 'id')
            ->mapWithKeys(fn ($name, $id) => [(string) $id => $name])
            ->all();
    }
}

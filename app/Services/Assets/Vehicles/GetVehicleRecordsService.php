<?php

namespace App\Services\Assets\Vehicles;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Services\Config\VehicleFieldsConfigService;
use App\Models\Assets\Vehicles\CompanyVehicleRecord;

/**
 * Class GetVehicleRecordsService.
 * Reads the vehicle lists (VehicleFieldsConfigService::RECORDS) for Vehicle info: the rows of a list, and what the
 * overview and the costs tab calculate from them (needs attention, upcoming deadlines, costs, fuel consumption).
 *
 * States ("looks") of an entry, shown with the vehicle-state-badge partial:
 *   valid | due-soon | expired (by a date, the same rule as the registration) | open | progress | info | replaced
 *
 * Usage: GetVehicleRecordsService::rows(16, 'deadline');
 *        GetVehicleRecordsService::costs($vehicle, 2026);
 */
class GetVehicleRecordsService
{
    /**The look of a state option. Options the company adds itself are shown as "info". */
    public const STATE_LOOKS = [
        'OK'             => 'valid',
        'Missing'        => 'expired',
        'Damaged'        => 'due-soon',
        'Open'           => 'open',
        'In progress'    => 'progress',
        'Fixed'          => 'valid',
        'On the vehicle' => 'valid',
        'Stored'         => 'info',
        'Replace soon'   => 'due-soon',
        'Worn out'       => 'expired',
        'In repair'      => 'progress',
        'Repaired'       => 'valid',
        'Closed'         => 'info',
        'Paid'           => 'valid',
    ];

    /**Cost category of a list in the costs (service and deadlines: by their type / kind) */
    public const COST_LABELS = ['fuel' => 'Fuel', 'damage' => 'Damage (company share)', 'fine' => 'Fines paid by the company'];

    /**Looks that the overview lists under "needs attention" */
    public const ATTENTION_LOOKS = ['expired', 'due-soon', 'open', 'progress'];

    /**Rows of a list shown at once */
    public const LIMIT = 50;

    /**
     * The rows of a list, newest first.
     *
     * @param int $vehicleId
     * @param string $type
     * @param int $limit
     * @return array ['definition' => visible definition | NULL, 'rows' => [...], 'total' => int]
     *   row: ['id', 'cells' => [field => text], 'look' => state look | NULL, 'stateText' => text, 'files' => [field => ['name', 'size']]]
     */
    public static function rows(int $vehicleId, string $type, int $limit = self::LIMIT): array
    {
        $definition = app(VehicleFieldsConfigService::class)->visibleRecord($type);
        if ($definition === NULL) return ['definition' => NULL, 'rows' => [], 'total' => 0];

        $query = CompanyVehicleRecord::where('vehicle_id', $vehicleId)->where('type', $type);
        $total = (clone $query)->count();
        $records = $query->orderByRaw('COALESCE(`date`, `due_at`) IS NULL')->orderByDesc(DB::raw('COALESCE(`date`, `due_at`)'))->orderByDesc('id')->limit($limit)->get();

        self::preloadNames($records, $definition['fields']);
        $current = $type === 'deadline' ? self::currentDeadlineIds($vehicleId) : [];
        $consumption = $type === 'fuel' ? self::fillConsumption($vehicleId) : [];

        $rows = [];
        foreach ($records as $record) {
            $cells = [];
            $files = [];
            foreach ($definition['fields'] as $field => $fieldDefinition) {
                $value = $record->value($field, $fieldDefinition);
                if ($fieldDefinition['type'] === 'file') {
                    if (is_array($value) && isset($value['path'])) $files[$field] = ['name' => $value['name'] ?? basename($value['path']), 'size' => (int) ($value['size'] ?? 0)];
                    $cells[$field] = $files[$field]['name'] ?? NULL;
                    continue;
                }
                $cells[$field] = self::display($fieldDefinition, $value);
            }
            if ($type === 'fuel') $cells['consumption'] = isset($consumption[$record->id]) ? ManageVehicleFieldService::formatNumber(round($consumption[$record->id], 1)) : NULL;

            [$look, $stateText] = self::state($record, $type, $definition, $current);
            $rows[] = ['id' => $record->id, 'cells' => $cells, 'look' => $look, 'stateText' => $stateText, 'files' => $files];
        }

        return ['definition' => $definition, 'rows' => $rows, 'total' => $total];
    }

    /**
     * The values of one entry for the edit modal: dates Y-m-d, selects as strings, a switch TRUE / FALSE.
     */
    public static function formValues(CompanyVehicleRecord $record, array $definition): array
    {
        $values = [];
        foreach ($definition['fields'] as $field => $fieldDefinition) {
            if ($fieldDefinition['type'] === 'file') continue;
            $value = $record->value($field, $fieldDefinition);
            $values[$field] = match (TRUE) {
                $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                $fieldDefinition['type'] === 'switch' => (bool) $value,
                $fieldDefinition['type'] === 'number' => $value === NULL ? '' : (ManageVehicleFieldService::isMoney($fieldDefinition) ? ManageVehicleFieldService::formatMoney($value) : ManageVehicleFieldService::formatNumber($value)),
                default => $value === NULL ? '' : (string) $value,
            };
        }
        return $values;
    }

    /**A value as the list shows it */
    public static function display(array $definition, $value): ?string
    {
        if ($definition['type'] === 'switch') return $value ? translator('Yes') : NULL;
        if ($definition['type'] === 'select' && $value !== NULL && $value !== '' && !in_array($definition['options'], VehicleFieldsConfigService::DYNAMIC_OPTIONS, TRUE)) {
            return translator((string) $value);
        }
        return ManageVehicleFieldService::displayValue($definition, $value);
    }

    /**
     * State of an entry.
     *
     * @return array [look | NULL, text]
     */
    private static function state(CompanyVehicleRecord $record, string $type, array $definition, array $currentDeadlines): array
    {
        if ($type === 'deadline') {
            if (!in_array($record->id, $currentDeadlines, TRUE)) return ['replaced', translator('Replaced')];
            return self::dueLook($record->due_at);
        }

        $stateDefinition = collect($definition['fields'])->firstWhere('column', 'state');
        if ($stateDefinition !== NULL && $record->state !== NULL) {
            $look = self::STATE_LOOKS[$record->state] ?? 'info';
            /**A thing in order that expires (first aid kit, ...): its date decides */
            if ($look === 'valid' && $record->due_at !== NULL) return self::dueLook($record->due_at);
            return [$look, translator($record->state)];
        }

        if ($record->due_at !== NULL) return self::dueLook($record->due_at);
        return [NULL, ''];
    }

    /**Look + text of a due date */
    private static function dueLook(?Carbon $date): array
    {
        $look = CompanyVehicle::dueStatus($date);
        $text = ['valid' => 'Valid', 'due-soon' => 'Due soon', 'expired' => 'Expired', 'no-expiry' => 'No expiry'][$look];
        return [$look === 'no-expiry' ? 'info' : $look, translator($text)];
    }

    /**
     * The newest deadline of each kind (the others are replaced by it).
     *
     * @return array record IDs
     */
    private static function currentDeadlineIds(int $vehicleId): array
    {
        $current = [];
        $records = CompanyVehicleRecord::where('vehicle_id', $vehicleId)->where('type', 'deadline')
            ->orderByDesc('due_at')->orderByDesc('id')->get(['id', 'data', 'due_at']);
        foreach ($records as $record) {
            $kind = (string) ($record->data['kind'] ?? '');
            if (!isset($current[$kind])) $current[$kind] = $record->id;
        }
        return array_values($current);
    }

    /**
     * L/100 km of each fuel entry: its litres over the km since the fill before (by km).
     *
     * @return array [record id => L/100 km]
     */
    private static function fillConsumption(int $vehicleId): array
    {
        $fills = CompanyVehicleRecord::where('vehicle_id', $vehicleId)->where('type', 'fuel')->whereNotNull('km')
            ->orderBy('km')->orderBy('date')->get(['id', 'km', 'data']);
        $result = [];
        $previousKm = NULL;
        foreach ($fills as $fill) {
            $litres = (float) ($fill->data['litres'] ?? 0);
            if ($previousKm !== NULL && $fill->km > $previousKm && $litres > 0) $result[$fill->id] = $litres / ($fill->km - $previousKm) * 100;
            $previousKm = $fill->km;
        }
        return $result;
    }

    /**Read the names of the workers / sites of the rows at once */
    private static function preloadNames($records, array $fields): void
    {
        foreach (VehicleFieldsConfigService::DYNAMIC_OPTIONS as $kind) {
            $ids = [];
            foreach ($fields as $field => $definition) {
                if ($definition['type'] !== 'select' || $definition['options'] !== $kind) continue;
                foreach ($records as $record) $ids[] = $record->value($field, $definition);
            }
            if (!empty($ids)) VehicleFieldOptions::names($kind, $ids);
        }
    }

    /* ======================== Overview / costs ======================== */

    /**
     * What needs attention: expired / due soon deadlines and equipment, open defects, damage, fines, worn tyres.
     * (The registration and the service are added by the overview, it knows the mileage.)
     *
     * @return array [['look', 'label', 'text', 'when', 'sort']]
     */
    public static function attention(CompanyVehicle $vehicle): array
    {
        $resolved = app(VehicleFieldsConfigService::class)->resolve()['records'];
        $visible = array_merge(...array_values($resolved ?: [[]]));
        $items = [];
        $current = isset($visible['deadline']) ? self::currentDeadlineIds($vehicle->id) : [];

        foreach (['deadline', 'equipment', 'document', 'defect', 'tyre', 'damage', 'fine'] as $type) {
            if (!isset($visible[$type])) continue;
            $definition = $visible[$type];
            $records = CompanyVehicleRecord::where('vehicle_id', $vehicle->id)->where('type', $type)
                ->when($type === 'deadline', fn ($query) => $query->whereIn('id', $current ?: [0]))
                ->orderByDesc('id')->limit(200)->get();
            self::preloadNames($records, $definition['fields']);

            foreach ($records as $record) {
                [$look, $stateText] = self::state($record, $type, $definition, $current);
                if (!in_array($look, self::ATTENTION_LOOKS, TRUE)) continue;
                $items[] = [
                    'look'  => $look,
                    'label' => $stateText,
                    'text'  => translator($definition['label']) . ': ' . self::summary($record, $type, $definition),
                    'when'  => $record->due_at ? self::when($record->due_at) : ($record->date ? translator('since') . ' ' . $record->date->format('d.m.Y') : ''),
                    'sort'  => $record->due_at?->timestamp ?? $record->date?->timestamp ?? PHP_INT_MAX,
                ];
            }
        }
        return $items;
    }

    /**
     * The current deadlines (newest of each kind) and the equipment / documents that expire, by date.
     *
     * @return array [['item', 'due' => Carbon, 'look', 'label']]
     */
    public static function upcoming(CompanyVehicle $vehicle): array
    {
        $config = app(VehicleFieldsConfigService::class);
        $items = [];

        $deadline = $config->visibleRecord('deadline');
        if ($deadline !== NULL) {
            $records = CompanyVehicleRecord::whereIn('id', self::currentDeadlineIds($vehicle->id) ?: [0])->get();
            foreach ($records as $record) {
                [$look, $label] = self::dueLook($record->due_at);
                $items[] = ['item' => translator((string) ($record->data['kind'] ?? '')), 'due' => $record->due_at, 'look' => $look, 'label' => $label];
            }
        }
        foreach (['equipment' => 'item', 'document' => 'name'] as $type => $nameField) {
            $definition = $config->visibleRecord($type);
            if ($definition === NULL) continue;
            $records = CompanyVehicleRecord::where('vehicle_id', $vehicle->id)->where('type', $type)->whereNotNull('due_at')->get();
            foreach ($records as $record) {
                [$look, $label] = self::dueLook($record->due_at);
                $items[] = ['item' => translator((string) ($record->data[$nameField] ?? '')), 'due' => $record->due_at, 'look' => $look, 'label' => $label];
            }
        }
        return $items;
    }

    /**
     * The company's costs of a vehicle in a year, by category: fuel, service (by its type), each deadline kind,
     * damage and fines the company pays (the "amount" of the entries).
     *
     * @return array ['categories' => [['label', 'amount', 'share']], 'total' => float]
     */
    public static function costs(CompanyVehicle $vehicle, int $year): array
    {
        $resolved = app(VehicleFieldsConfigService::class)->resolve()['records'];
        $visible = array_merge(...array_values($resolved ?: [[]]));

        $records = CompanyVehicleRecord::where('vehicle_id', $vehicle->id)
            ->whereIn('type', array_keys($visible))
            ->whereNotNull('amount')->where('amount', '>', 0)
            ->where(fn ($query) => $query->whereYear('date', $year)->orWhere(fn ($query) => $query->whereNull('date')->whereYear('due_at', $year)))
            ->get(['type', 'amount', 'data']);

        $categories = [];
        foreach ($records as $record) {
            $label = match ($record->type) {
                'service'  => translator((string) ($record->data['serviceType'] ?? 'Service')),
                'deadline' => translator((string) ($record->data['kind'] ?? 'Deadlines')),
                default    => translator(self::COST_LABELS[$record->type] ?? $visible[$record->type]['label']),
            };
            $categories[$label] = ($categories[$label] ?? 0) + (float) $record->amount;
        }
        arsort($categories);
        $total = array_sum($categories);

        return [
            'categories' => array_map(fn ($label, $amount) => ['label' => $label, 'amount' => round($amount, 2), 'share' => $total > 0 ? $amount / $total * 100 : 0], array_keys($categories), $categories),
            'total' => round($total, 2),
        ];
    }

    /**
     * Fuel of a year: litres, amount and the average consumption (litres after the first fill / km between the fills).
     *
     * @return array ['litres', 'amount', 'consumption' => L/100 km | NULL, 'fills']
     */
    public static function fuel(CompanyVehicle $vehicle, int $year): array
    {
        if (app(VehicleFieldsConfigService::class)->visibleRecord('fuel') === NULL) return ['litres' => 0, 'amount' => 0, 'consumption' => NULL, 'fills' => 0];

        $fills = CompanyVehicleRecord::where('vehicle_id', $vehicle->id)->where('type', 'fuel')->whereYear('date', $year)
            ->orderBy('km')->orderBy('date')->get(['km', 'amount', 'data']);

        $litres = $fills->sum(fn ($fill) => (float) ($fill->data['litres'] ?? 0));
        $withKm = $fills->whereNotNull('km')->values();
        $consumption = NULL;
        if ($withKm->count() >= 2) {
            $distance = $withKm->last()->km - $withKm->first()->km;
            $used = $withKm->slice(1)->sum(fn ($fill) => (float) ($fill->data['litres'] ?? 0));
            if ($distance > 0) $consumption = $used / $distance * 100;
        }

        return ['litres' => round($litres, 1), 'amount' => round((float) $fills->sum('amount'), 2), 'consumption' => $consumption, 'fills' => $fills->count()];
    }

    /**Short text of an entry for the overview: its main field */
    private static function summary(CompanyVehicleRecord $record, string $type, array $definition): string
    {
        $main = ['deadline' => 'kind', 'equipment' => 'item', 'document' => 'name', 'defect' => 'description', 'tyre' => 'set', 'damage' => 'description', 'fine' => 'offence'][$type] ?? NULL;
        $value = $main && isset($definition['fields'][$main]) ? self::display($definition['fields'][$main], $record->value($main, $definition['fields'][$main])) : NULL;
        return \Illuminate\Support\Str::limit((string) ($value ?? '#' . $record->id), 90);
    }

    /**"in 9 days" / "overdue 1 day" / "today" */
    private static function when(Carbon $date): string
    {
        $days = (int) now()->startOfDay()->diffInDays($date, FALSE);
        if ($days === 0) return translator('today');
        if ($days > 0) return translator('in') . " $days " . translator($days === 1 ? 'day' : 'days');
        return translator('overdue') . ' ' . abs($days) . ' ' . translator(abs($days) === 1 ? 'day' : 'days');
    }
}

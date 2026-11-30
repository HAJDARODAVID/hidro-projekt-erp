<?php

namespace App\Services\Assets\Vehicles;

use App\Services\BaseService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Class GetVehicleMileageLogService.
 * The mileage log of a company vehicle (Assets -> Vehicle info -> Mileage log): the start / end km
 * entered on the work day reports, newest first, with the date and the construction site of the report.
 *
 * Entries that can't be right (end < start, a value missing, more than SUSPICIOUS_KM_PER_DAY in a day)
 * are marked as suspicious and left out of the distance totals.
 *
 * Usage: GetVehicleMileageLogService::byVehicleId(12)->execute()->getData()
 *        => ['entries' => [...], 'total' => 438, 'distanceThisYear' => 12500, 'suspicious' => 2]
 */
class GetVehicleMileageLogService extends BaseService
{
    /**More km than this on one report is most likely a typo */
    public const SUSPICIOUS_KM_PER_DAY = 1500;

    private int $vehicleId;

    private int $limit;

    private function __construct(int $vehicleId, int $limit)
    {
        $this->vehicleId = $vehicleId;
        $this->limit = max(1, $limit);
    }

    /**
     * @param int $vehicleId
     * @param int $limit how many of the newest entries to return
     * @return self
     */
    public static function byVehicleId(int $vehicleId, int $limit = 100): self
    {
        return new self($vehicleId, $limit);
    }

    public function execute(): self
    {
        $base = fn () => DB::table('company_cars_mileage as m')
            ->leftJoin('working_day_record as w', 'w.id', '=', 'm.wdr_id')
            ->where('m.car_id', $this->vehicleId);

        $rows = $base()
            ->leftJoin('construction_sites as c', 'c.id', '=', 'w.construction_site_id')
            ->orderByDesc('w.date')
            ->orderByDesc('m.id')
            ->limit($this->limit)
            ->get(['m.id', 'w.date', 'c.name as site', 'm.start_mileage', 'm.end_mileage']);

        $entries = $rows->map(function ($row) {
            $start = $row->start_mileage === NULL ? NULL : (int) $row->start_mileage;
            $end = $row->end_mileage === NULL ? NULL : (int) $row->end_mileage;
            $distance = ($start !== NULL && $end !== NULL) ? $end - $start : NULL;
            return [
                'id'         => (int) $row->id,
                'date'       => $row->date ? Carbon::parse($row->date) : NULL,
                'site'       => $row->site,
                'start'      => $start,
                'end'        => $end,
                'distance'   => $distance,
                'suspicious' => $distance === NULL || $distance < 0 || $distance > self::SUSPICIOUS_KM_PER_DAY,
            ];
        })->all();

        $distanceThisYear = (int) $base()
            ->whereYear('w.date', now()->year)
            ->whereNotNull('m.start_mileage')
            ->whereNotNull('m.end_mileage')
            ->whereColumn('m.end_mileage', '>=', 'm.start_mileage')
            ->whereRaw('m.end_mileage - m.start_mileage <= ?', [self::SUSPICIOUS_KM_PER_DAY])
            ->sum(DB::raw('m.end_mileage - m.start_mileage'));

        return $this->setData([
            'entries'          => $entries,
            'total'            => $base()->count(),
            'distanceThisYear' => $distanceThisYear,
            'suspicious'       => count(array_filter($entries, fn ($entry) => $entry['suspicious'])),
        ]);
    }
}

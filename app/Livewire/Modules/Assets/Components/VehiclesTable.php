<?php

namespace App\Livewire\Modules\Assets\Components;

use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Builder;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Models\Assets\Vehicles\CompanyVehicleStatus;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;
use App\Services\Assets\Vehicles\GetVehicleCurrentMileageService;

/**
 * Assets -> Vehicles: all the company vehicles with the registration, mileage and service status.
 * A row opens the vehicle in Vehicle info. Shows the vehicles in use, the status filter shows the others.
 */
class VehiclesTable extends DataTableComponent
{
    protected $model = CompanyVehicle::class;

    /**Badge partial of the due states (shared with the worker certificates) */
    private const BADGE = 'livewire.modules.employees.components.partials.certificate-state-badge';

    /** @var array|null [vehicle id => km], loaded once per request */
    private ?array $currentMileage = NULL;

    public function configure(): void
    {
        $this->setPrimaryKey('id')
            ->setDefaultSort('car_plates', 'asc')
            ->setAdditionalSelects(['company_cars.last_service_at', 'company_cars.service_every'])
            ->setTableRowUrl(fn ($row) => route('getVehicleInfo', ['vehicle' => $row->id]))
            ->setTdAttributes(function (Column $column) {
                if ($column->getTitle() === '' || $column->isField('id')) return ['style' => 'width: 20px !important'];
                return [];
            });
    }

    public function columns(): array
    {
        return [
            Column::make('#', 'id'),
            Column::make(translator('Plates'), 'car_plates')
                ->sortable()
                ->searchable(),
            Column::make(translator('Brand'), 'brand')
                ->sortable()
                ->searchable(),
            Column::make(translator('Model'), 'model')
                ->sortable()
                ->searchable(),
            Column::make(translator('Registration valid until'), 'valid_to')
                ->sortable()
                ->format(fn ($value, $row) => $this->registration($row))
                ->html(),
            Column::make(translator('Mileage (km)'))
                ->label(fn ($row) => $this->km($this->mileageOf($row->id))),
            Column::make(translator('Service'))
                ->label(fn ($row) => $this->service($row))
                ->html(),
            Column::make(translator('Status'), 'active')
                ->format(fn ($value) => translator(CompanyVehicleStatus::setByStatus((int) $value)->description())),
            Column::make('')
                ->label(fn ($row) => view('components.table.table-actions', ['row' => $row, 'livewire' => 'modules.assets.components.vehicle-table-actions']))
                ->unclickable(),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make(translator('Status'), 'active')
                ->options([
                    ''                                                       => translator('All'),
                    CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_ACTIVE      => translator('Active'),
                    CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_INACTIVE    => translator('Decommissioned'),
                ])
                ->setFilterDefaultValue((string) CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_ACTIVE)
                ->filter(fn (Builder $builder, string $value) => $builder->where('company_cars.active', (int) $value)),
        ];
    }

    public function builder(): Builder
    {
        return CompanyVehicle::query();
    }

    private function mileageOf(int $vehicleId): ?int
    {
        $this->currentMileage ??= GetVehicleCurrentMileageService::byVehicleIds();
        return $this->currentMileage[$vehicleId] ?? NULL;
    }

    private function km(?int $km): string
    {
        return $km === NULL ? '—' : number_format($km, 0, ',', '.');
    }

    /**Date and badge of the registration */
    private function registration(CompanyVehicle $row): string
    {
        if ($row->valid_to === NULL) return '—';
        $state = $row->registrationStatus();
        $badge = $state === CompanyVehicle::STATUS_VALID ? '' : view(self::BADGE, ['state' => $state])->render();
        return e(Carbon::parse($row->valid_to)->format('d.m.Y')) . ' ' . $badge;
    }

    /**Km to the next service and its badge, '—' when the service interval isn't set */
    private function service(CompanyVehicle $row): string
    {
        $mileage = $this->mileageOf($row->id);
        $state = $row->serviceStatus($mileage);
        if ($state === CompanyVehicle::STATUS_NO_EXPIRY) return '—';

        $kmLeft = $row->kmToService($mileage);
        $text = $kmLeft < 0
            ? translator('overdue') . ' ' . $this->km(abs($kmLeft)) . ' km'
            : translator('in') . ' ' . $this->km($kmLeft) . ' km';
        return view(self::BADGE, ['state' => $state, 'text' => $text])->render();
    }
}

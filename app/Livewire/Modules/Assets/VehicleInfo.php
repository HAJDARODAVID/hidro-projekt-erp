<?php

namespace App\Livewire\Modules\Assets;

use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Models\Assets\Vehicles\CompanyVehicleStatus;
use App\Services\Application\Acl\AclService;
use App\Livewire\Modules\Assets\Components\ChangeVehicleStatus;
use App\Livewire\Modules\Assets\Components\CreateVehicleModal;
use App\Services\Config\VehicleFieldsConfigService;
use App\Livewire\Modules\Assets\Components\VehicleFieldsConfigurator;

class VehicleInfo extends LivewireController
{
    /**Event of the "new vehicle" modal (CreateVehicleModal) after a vehicle is created */
    public const CREATED_EVENT = 'vehicle-created';

    /**Event of the basic info after the plates / brand / model changed */
    public const INFO_CHANGED_EVENT = 'vehicle-info-changed';

    /**Can the user create vehicles? Only for the button, CreateVehicleModal checks again. */
    #[Locked]
    public bool $canCreate = FALSE;

    /**Can the user change the vehicle status? Only for the header button, ChangeVehicleStatus checks again. */
    #[Locked]
    public bool $canChangeStatus = FALSE;

    #[Url('search')]
    public $vehicleSearch = NULL;

    /**Show the decommissioned vehicles in the list too */
    #[Url('all')]
    public $showDecommissioned = FALSE;

    /**Selected vehicle */
    #[Url('vehicle')]
    public $selectedVehicle = NULL;

    /**The vehicles of the list */
    public $vehicles = [];

    /**Super admin: sees the configurator and the problems of the customization file. Only for the view. */
    #[Locked]
    public bool $isSuperAdmin = FALSE;

    /**Raised when the configurator saved: the tab components are mounted again with the new fields */
    public int $configVersion = 0;

    public function mount()
    {
        $this->canCreate = AclService::current()->can(CreateVehicleModal::PERMISSION);
        $this->canChangeStatus = AclService::current()->can(ChangeVehicleStatus::PERMISSION);
        $this->isSuperAdmin = AclService::current()->isSuperAdmin();
        $this->loadTabs();
        /**?tab=mileage: open that tab */
        $tab = request()->query('tab');
        if ($this->selectedVehicle && is_string($tab)) $this->selectTab($tab);

        /**A decommissioned vehicle opened by its link: show the decommissioned ones too, so it is in the list */
        if ($this->selectedVehicle && !$this->showDecommissioned) {
            $status = CompanyVehicle::whereKey((int) $this->selectedVehicle)->value('active');
            if ($status !== NULL && (int) $status !== CompanyVehicleStatus::COMPANY_VEHICLE_STATUS_ACTIVE) $this->showDecommissioned = TRUE;
        }
        $this->getVehicles();
    }

    private function loadTabs(): void
    {
        $this->setTabs(array_map(fn($label) => translator($label), app(VehicleFieldsConfigService::class)->resolve()['tabs']));
    }

    /**
     * The configurator saved the company's file: tabs / fields / lists may have changed.
     * The open tab stays when it still exists.
     */
    #[On(VehicleFieldsConfigurator::SAVED_EVENT)]
    public function fieldsCustomized(): void
    {
        $activeTab = $this->activeTab;
        $this->loadTabs();
        $this->selectTab($activeTab);
        $this->configVersion++;
    }

    /**
     * Get the vehicles of the list, by plates.
     * The search looks in the plates, brand and model of all the vehicles.
     */
    private function getVehicles(): void
    {
        $search = is_string($this->vehicleSearch) ? trim($this->vehicleSearch) : '';

        $this->vehicles = CompanyVehicle::query()
            ->when(!$this->showDecommissioned, fn($query) => $query->active())
            ->when($search !== '', fn($query) => $query->where(fn($query) => $query
                ->where('car_plates', 'LIKE', '%' . $search . '%')
                ->orWhere('brand', 'LIKE', '%' . $search . '%')
                ->orWhere('model', 'LIKE', '%' . $search . '%')))
            ->orderBy('car_plates')
            ->get(['id', 'car_plates', 'brand', 'model', 'active'])
            ->map(fn(CompanyVehicle $vehicle) => [
                'id'        => $vehicle->id,
                'plates'    => $vehicle->car_plates,
                'name'      => trim($vehicle->brand . ' ' . $vehicle->model),
                'indicator' => CompanyVehicleStatus::setByStatus((int) $vehicle->active)->indicator(),
            ])
            ->all();
    }

    public function updatedVehicleSearch($value): void
    {
        if ($value === '') $this->vehicleSearch = NULL;
        $this->getVehicles();
    }

    public function updatedShowDecommissioned(): void
    {
        $this->getVehicles();
    }

    public function resetVehicleSearchInput(): void
    {
        $this->reset('vehicleSearch');
        $this->getVehicles();
    }

    /**
     * Select a vehicle, or unselect it when it is selected already.
     */
    public function selectVehicle($id): void
    {
        $this->selectedVehicle = $this->selectedVehicle == $id ? NULL : (int) $id;
    }

    /**
     * A vehicle was created in the "new vehicle" modal: show it in the list (search cleared) and select it.
     */
    #[On(self::CREATED_EVENT)]
    public function vehicleCreated($id): void
    {
        $this->reset('vehicleSearch');
        $this->getVehicles();
        $this->selectedVehicle = (int) $id;
        $this->activeTab = array_key_first($this->tabs);
    }

    /**
     * The plates / brand / model or the status of a vehicle changed: refresh the list (and the title).
     */
    #[On(self::INFO_CHANGED_EVENT)]
    #[On(ChangeVehicleStatus::CHANGED_EVENT)]
    public function refreshVehicles(): void
    {
        $this->getVehicles();
    }

    public function render()
    {
        $resolved = app(VehicleFieldsConfigService::class)->resolve();
        return view('livewire.modules.assets.vehicle-info', [
            'fields'   => $resolved['fields'],
            'records'  => $resolved['records'],
            'warnings' => $this->isSuperAdmin ? $resolved['warnings'] : [],
            'selectedVehicleData' => $this->selectedVehicle
                ? CompanyVehicle::find((int) $this->selectedVehicle, ['id', 'car_plates', 'brand', 'model', 'active'])
                : NULL,
        ]);
    }
}

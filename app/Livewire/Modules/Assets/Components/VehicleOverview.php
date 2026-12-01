<?php

namespace App\Livewire\Modules\Assets\Components;

use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Services\Application\Acl\AclService;
use App\Services\Config\VehicleFieldsConfigService;
use App\Services\Assets\Vehicles\GetVehicleInfoService;
use App\Services\Assets\Vehicles\GetVehicleRecordsService;
use App\Services\Assets\Vehicles\ManageVehicleFieldService;
use App\Services\Assets\Vehicles\UpdateVehicleAvatarService;
use App\Services\Assets\CompanyAssets\CompanyAssetDto;
use App\Services\Assets\Vehicles\GetVehicleMileageLogService;

/**
 * Assets -> Vehicle info -> Overview: the picture, the key facts, the figures (mileage, service, consumption, costs,
 * book value), what needs attention and the upcoming deadlines. Everything is calculated, nothing is typed here
 * except the picture (ACL permission assets.vehicles.edit, checked again on save).
 */
class VehicleOverview extends LivewireController
{
    use WithFileUploads;

    /**Fields shown as the key facts, when the company uses them */
    public const FACTS = ['plates', 'vin', 'category', 'bodyType', 'firstRegistration', 'fuelType', 'emissionClass', 'driver', 'site', 'owner'];

    /**Upcoming deadlines shown */
    public const UPCOMING_LIMIT = 8;

    #[Locked]
    public int $vehicleId;

    #[Locked]
    public bool $canEdit = FALSE;

    /**New picture (Livewire temporary upload) */
    public $picture = NULL;

    public function mount()
    {
        $this->canEdit = AclService::current()->can(VehicleFieldsForm::EDIT_PERMISSION);
    }

    /**The status was changed with the status button, or an entry was saved: render() reads everything again */
    #[On(ChangeVehicleStatus::CHANGED_EVENT)]
    #[On(VehicleRecords::CHANGED_EVENT)]
    public function refreshOverview(): void
    {
    }

    /**Check a picked picture right away, it is saved with savePicture() */
    public function updatedPicture(): void
    {
        $this->validateOnly('picture', ['picture' => UpdateVehicleAvatarService::rules()], [], ['picture' => translator('Picture')]);
    }

    public function savePicture()
    {
        if (!AclService::current()->can(VehicleFieldsForm::EDIT_PERMISSION)) {
            $this->reset('picture');
            return $this->showException(translator('You are not allowed to change the vehicle info!'));
        }
        if ($this->picture === NULL) return;

        $service = (new UpdateVehicleAvatarService($this->vehicleId))->upload($this->picture);
        $this->reset('picture');
        if (!$service->getResponseStatus()) return $this->showException($service->getResponse()['message']);

        $this->notifyMe($service->getResponse()['message']);
    }

    public function cancelPicture(): void
    {
        $this->reset('picture');
        $this->resetValidation('picture');
    }

    public function render()
    {
        $info = GetVehicleInfoService::byId($this->vehicleId);
        $overview = $info->overview();
        $vehicle = CompanyVehicle::with('asset')->find($this->vehicleId);
        if ($vehicle === NULL || empty($overview)) {
            return view('livewire.modules.assets.components.vehicle-overview', ['overview' => [], 'facts' => [], 'figures' => [], 'attention' => [], 'upcoming' => []]);
        }

        $config = app(VehicleFieldsConfigService::class);
        $visible = $config->visibleFields();
        $year = (int) now()->year;

        /**Key facts: the inventory number + the facts the company uses, with a value */
        $facts = [['label' => translator('Inventory nr'), 'value' => $overview['inventoryNumber'] ?? NULL]];
        foreach (self::FACTS as $field) {
            if (!isset($visible[$field])) continue;
            $value = ManageVehicleFieldService::displayValue($visible[$field], ManageVehicleFieldService::stored($vehicle, $field, $visible[$field]));
            if ($value !== NULL) $facts[] = ['label' => translator($visible[$field]['label']), 'value' => $value];
        }

        /**Figures */
        $km = fn ($value) => $value === NULL ? '—' : number_format($value, 0, ',', '.') . ' km';
        $money = fn ($value) => number_format((float) $value, 2, ',', '.') . ' €';
        $distanceThisYear = (int) (GetVehicleMileageLogService::byVehicleId($this->vehicleId, 1)->execute()->getData()['distanceThisYear'] ?? 0);
        $figures = [
            ['label' => translator('Current mileage'), 'value' => $km($overview['currentMileage']), 'sub' => translator('last mileage entry')],
            ['label' => translator('Driven in') . " $year", 'value' => $km($distanceThisYear), 'sub' => translator('from the work day reports')],
        ];
        $nextDate = $vehicle->nextServiceDate();
        if ($overview['nextServiceAt'] !== NULL || $nextDate !== NULL) {
            /**km left when the mileage is known, else the date, else the km of the next service */
            $figures[] = [
                'label' => translator('Next service'),
                'value' => match (TRUE) {
                    $overview['kmToService'] !== NULL => $overview['kmToService'] < 0
                        ? translator('overdue') . ' ' . $km(abs($overview['kmToService']))
                        : translator('in') . ' ' . $km($overview['kmToService']),
                    $nextDate !== NULL => $nextDate->format('d.m.Y'),
                    default => $km($overview['nextServiceAt']),
                },
                'sub'   => trim(($overview['nextServiceAt'] !== NULL ? translator('at') . ' ' . $km($overview['nextServiceAt']) : '') . ($nextDate ? ' ' . translator('or by') . ' ' . $nextDate->format('d.m.Y') : '')),
            ];
        }
        $fuel = GetVehicleRecordsService::fuel($vehicle, $year);
        if ($fuel['consumption'] !== NULL) {
            $figures[] = [
                'label' => translator('Average consumption'),
                'value' => number_format($fuel['consumption'], 1, ',', '.') . ' L/100 km',
                'sub'   => $vehicle->consumption_norm ? translator('norm') . ' ' . number_format($vehicle->consumption_norm, 1, ',', '.') . ' L/100 km' : "$year",
            ];
        }
        $costs = GetVehicleRecordsService::costs($vehicle, $year);
        if ($costs['total'] > 0) {
            $figures[] = [
                'label' => translator('Costs in') . " $year",
                'value' => $money($costs['total']),
                'sub'   => $distanceThisYear > 0 ? number_format($costs['total'] / $distanceThisYear, 2, ',', '.') . ' € ' . translator('per km') : '',
            ];
        }
        if ($vehicle->asset !== NULL && ($vehicle->purchase_price || $vehicle->asset->purchase_price)) {
            $vehicle->asset->setRelation('vehicle', $vehicle);
            $asset = CompanyAssetDto::fromModel($vehicle->asset);
            $figures[] = ['label' => translator('Book value'), 'value' => $money($asset->bookValue()), 'sub' => translator('purchase price') . ' ' . $money($asset->purchasePrice)];
        }

        /**Needs attention: the registration and the service, then the lists; expired first */
        $attention = [];
        if (in_array($overview['registrationStatus'], ['expired', 'due-soon'], TRUE)) {
            $attention[] = ['look' => $overview['registrationStatus'], 'label' => translator($overview['registrationStatus'] === 'expired' ? 'Expired' : 'Due soon'),
                'text' => translator('Registration') . ' ' . $overview['validTo']->format('d.m.Y'), 'when' => '', 'sort' => $overview['validTo']->timestamp];
        }
        if (in_array($overview['serviceStatus'], ['expired', 'due-soon'], TRUE)) {
            $attention[] = ['look' => $overview['serviceStatus'], 'label' => translator($overview['serviceStatus'] === 'expired' ? 'Overdue' : 'Due soon'),
                'text' => translator('Service') . ($overview['nextServiceAt'] !== NULL ? ' ' . translator('at') . ' ' . $km($overview['nextServiceAt']) : '') . ($nextDate ? ' / ' . $nextDate->format('d.m.Y') : ''),
                'when' => '', 'sort' => 0];
        }
        $attention = array_merge($attention, GetVehicleRecordsService::attention($vehicle));
        $rank = ['expired' => 0, 'due-soon' => 1, 'open' => 2, 'progress' => 3];
        usort($attention, fn ($a, $b) => [$rank[$a['look']] ?? 9, $a['sort']] <=> [$rank[$b['look']] ?? 9, $b['sort']]);

        /**Upcoming deadlines: the registration, the service date and the lists, by date */
        $upcoming = [];
        if ($overview['validTo'] !== NULL) {
            $upcoming[] = ['item' => translator('Registration & technical inspection'), 'due' => $overview['validTo'], 'look' => $overview['registrationStatus'], 'label' => NULL];
        }
        if ($nextDate !== NULL) {
            $upcoming[] = ['item' => translator('Service'), 'due' => $nextDate, 'look' => CompanyVehicle::dueStatus($nextDate), 'label' => NULL];
        }
        $upcoming = array_merge($upcoming, GetVehicleRecordsService::upcoming($vehicle));
        usort($upcoming, fn ($a, $b) => $a['due']->timestamp <=> $b['due']->timestamp);
        $upcoming = array_slice($upcoming, 0, self::UPCOMING_LIMIT);

        return view('livewire.modules.assets.components.vehicle-overview', compact('overview', 'facts', 'figures', 'attention', 'upcoming'));
    }
}

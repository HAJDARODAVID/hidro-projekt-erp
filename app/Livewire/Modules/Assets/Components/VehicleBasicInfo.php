<?php

namespace App\Livewire\Modules\Assets\Components;

use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use App\Livewire\Modules\Assets\VehicleInfo;
use App\Services\Application\Acl\AclService;
use App\Services\Assets\Vehicles\VehicleFields;
use App\Services\Assets\Vehicles\GetVehicleInfoService;
use App\Services\Assets\Vehicles\UpdateVehicleInfoService;
use App\Services\Assets\Vehicles\UpdateVehicleAvatarService;

/**
 * Assets -> Vehicle info -> Basic info: the vehicle fields (saved one by one, like the worker basic info),
 * the picture, the registration / mileage / service overview and the status button.
 *
 * Changing the fields and the picture needs the ACL permission assets.vehicles.edit (checked again on every change).
 */
class VehicleBasicInfo extends LivewireController
{
    use WithFileUploads;

    /**ACL permission needed to change the vehicle info and picture */
    public const EDIT_PERMISSION = 'assets.vehicles.edit';

    #[Locked]
    public $vehicleId;

    /**Can the user change the fields? Only for the view, the server checks again on every change. */
    #[Locked]
    public bool $canEdit = FALSE;

    /**The editable fields, see VehicleFields::FIELDS */
    public array $vehicleInfo = [];

    /**New picture (Livewire temporary upload) */
    public $picture = NULL;

    public function mount()
    {
        $this->canEdit = AclService::current()->can(self::EDIT_PERMISSION);
        $this->getVehicleInfo();
    }

    private function getVehicleInfo(): void
    {
        $this->vehicleInfo = GetVehicleInfoService::byId((int) $this->vehicleId)->form();
    }

    /**
     * Runs after a field changed (on blur, dates on change).
     * Checks the permission, saves the field and marks it saved (is-valid) or not (is-invalid).
     */
    public function updatedVehicleInfo($value, $field)
    {
        $this->saved = [];
        $savedKey = 'vehicleInfo.' . $field;

        if (!AclService::current()->can(self::EDIT_PERMISSION)) {
            $this->getVehicleInfo();
            return $this->showException(translator('You are not allowed to change the vehicle info!'));
        }

        if (!array_key_exists($field, VehicleFields::FIELDS)) {
            $this->getVehicleInfo();
            return;
        }

        $service = (new UpdateVehicleInfoService((int) $this->vehicleId))->updateField($field, $value);
        if (!$service->getResponseStatus()) {
            $this->saved[$savedKey] = FALSE;
            return $this->showException($service->getResponse()['message']);
        }

        /**Show the value as it was saved (plates uppercase, numbers without separators, ...) */
        $this->vehicleInfo[$field] = $service->getResponse()['data']['value'];
        $this->saved[$savedKey] = TRUE;

        /**Plates, brand and model are shown in the vehicle list and the card title of the parent */
        if (in_array($field, ['plates', 'brand', 'model'], TRUE)) $this->dispatch(VehicleInfo::INFO_CHANGED_EVENT);
        $this->refreshTable(VehiclesTable::class);
    }

    /**
     * Runs after a picture was picked: check it right away, it is saved with savePicture().
     */
    public function updatedPicture(): void
    {
        $this->validateOnly('picture', ['picture' => UpdateVehicleAvatarService::rules()], [], ['picture' => translator('Picture')]);
    }

    public function savePicture()
    {
        if (!AclService::current()->can(self::EDIT_PERMISSION)) {
            $this->reset('picture');
            return $this->showException(translator('You are not allowed to change the vehicle info!'));
        }
        if ($this->picture === NULL) return;

        $service = (new UpdateVehicleAvatarService((int) $this->vehicleId))->upload($this->picture);
        $this->reset('picture');
        if (!$service->getResponseStatus()) return $this->showException($service->getResponse()['message']);

        $this->notifyMe($service->getResponse()['message']);
    }

    public function cancelPicture(): void
    {
        $this->reset('picture');
        $this->resetValidation('picture');
    }

    /**
     * The status was changed with the status button: the overview shows it.
     */
    #[On(\App\Livewire\Modules\Assets\Components\ChangeVehicleStatus::CHANGED_EVENT)]
    public function statusChanged(): void
    {
        // render() reads the overview again
    }

    public function render()
    {
        return view('livewire.modules.assets.components.vehicle-basic-info', [
            'overview' => GetVehicleInfoService::byId((int) $this->vehicleId)->overview(),
        ]);
    }
}

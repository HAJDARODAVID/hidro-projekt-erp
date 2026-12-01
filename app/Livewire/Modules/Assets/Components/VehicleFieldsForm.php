<?php

namespace App\Livewire\Modules\Assets\Components;

use Livewire\Attributes\On;
use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use App\Livewire\Modules\Assets\VehicleInfo;
use App\Services\Application\Acl\AclService;
use App\Services\Config\VehicleFieldsConfigService;
use App\Services\Assets\Vehicles\VehicleFieldOptions;
use App\Services\Assets\Vehicles\ManageVehicleFieldService;

/**
 * Assets -> Vehicle info: the fields of one tab (basic info, assignment, service plan, purchase, ... and the company's
 * own fields), as the company customized them (VehicleFieldsConfigService), shown by their group.
 * Every field saves itself when it is changed, like the workplaces (ManageVehicleFieldService).
 *
 * Changing needs the ACL permission assets.vehicles.edit (checked again on every change).
 */
class VehicleFieldsForm extends LivewireController
{
    /**ACL permission needed to change the vehicle info, the lists and the picture */
    public const EDIT_PERMISSION = 'assets.vehicles.edit';

    /**Sent after a value of the vehicle changed outside the form (e.g. a service entry reset the interval) */
    public const REFRESH_EVENT = 'vehicle-fields-refresh';

    #[Locked]
    public int $vehicleId;

    /**The tab of VehicleFieldsConfigService::TABS whose fields are shown */
    #[Locked]
    public string $tab;

    /**Can the user change the fields? Only for the view, the server checks again on every change. */
    #[Locked]
    public bool $canEdit = FALSE;

    /**Values of the vehicle [field => value] */
    public array $form = [];

    public function mount()
    {
        $this->canEdit = AclService::current()->can(self::EDIT_PERMISSION);
        $this->loadForm();
    }

    private function loadForm(): void
    {
        $this->form = ManageVehicleFieldService::form($this->vehicleId) ?? [];
    }

    /**The fields of this tab */
    private function tabFields(): array
    {
        return app(VehicleFieldsConfigService::class)->resolve()['fields'][$this->tab] ?? [];
    }

    #[On(self::REFRESH_EVENT)]
    public function refreshForm(): void
    {
        $this->loadForm();
        $this->saved = [];
    }

    /**
     * A field was changed (form.{field}, or form.{field}.{n} for checks).
     * Checks the permission, saves the field and marks it saved (is-valid) or not (is-invalid).
     */
    public function updatedForm($value, $path)
    {
        $field = explode('.', (string) $path, 2)[0];
        $savedKey = 'form.' . $field;
        $this->saved = [];

        if (!AclService::current()->can(self::EDIT_PERMISSION)) {
            $this->loadForm();
            return $this->showException(translator('You are not allowed to change the vehicle info!'));
        }
        if (!array_key_exists($field, $this->tabFields())) {
            $this->loadForm();
            return;
        }

        $service = (new ManageVehicleFieldService())->updateField($this->vehicleId, $field, $this->form[$field] ?? NULL);
        if (!$service->getResponseStatus()) {
            /**Show the saved value again */
            $this->form[$field] = (ManageVehicleFieldService::form($this->vehicleId) ?? [])[$field] ?? NULL;
            $this->saved[$savedKey] = FALSE;
            return $this->showException($service->getResponse()['message']);
        }

        $this->form[$field] = $service->getResponse()['data']['value'];
        $this->saved[$savedKey] = TRUE;

        /**Plates, brand and model are shown in the vehicle list and the card title of the parent */
        if (in_array($field, ['plates', 'brand', 'model'], TRUE)) $this->dispatch(VehicleInfo::INFO_CHANGED_EVENT);
    }

    public function render()
    {
        $fields = $this->tabFields();

        /**By group, in the order of the fields */
        $groups = [];
        $options = [];
        foreach ($fields as $field => $definition) {
            $groups[$definition['group']][$field] = $definition;
            if (in_array($definition['type'], ['select', 'checks'], TRUE)) {
                $current = $this->form[$field] ?? NULL;
                $options[$field] = VehicleFieldOptions::forSelect($definition['options'], is_scalar($current) && $current !== '' ? [$current] : []);
            }
        }

        return view('livewire.modules.assets.components.vehicle-fields-form', [
            'groups'  => $groups,
            'options' => $options,
        ]);
    }
}

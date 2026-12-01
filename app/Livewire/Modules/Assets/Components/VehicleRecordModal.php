<?php

namespace App\Livewire\Modules\Assets\Components;

use Livewire\WithFileUploads;
use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use App\Models\Assets\Vehicles\CompanyVehicle;
use App\Services\Application\Acl\AclService;
use App\Services\Config\VehicleFieldsConfigService;
use App\Models\Assets\Vehicles\CompanyVehicleRecord;
use App\Services\Assets\Vehicles\VehicleFieldOptions;
use App\Services\Assets\Vehicles\GetVehicleRecordsService;
use App\Services\Assets\Vehicles\ManageVehicleRecordService;

/**
 * New / edit an entry of a vehicle list (service, deadline, document, fuel, fine, ...).
 * Opened in the global modal (config/global-modal.php, key "vehicle-record"),
 * params: vehicleId, type (VehicleFieldsConfigService::RECORDS), recordId (edit; none = new).
 *
 * Needs the ACL permission assets.vehicles.edit (checked again on save). After the save
 * VehicleRecords::CHANGED_EVENT refreshes the list (and VehicleFieldsForm::REFRESH_EVENT the service plan).
 */
class VehicleRecordModal extends LivewireController
{
    use WithFileUploads;

    /**Params from the global modal: ['vehicleId' => int, 'type' => string, 'recordId' => int|null] */
    public array $params = [];

    #[Locked]
    public ?int $vehicleId = NULL;

    #[Locked]
    public ?string $type = NULL;

    #[Locked]
    public ?int $recordId = NULL;

    /**The list / vehicle / entry exists and the user may change it */
    #[Locked]
    public ?string $problem = NULL;

    /**Values of the form [field => value] */
    public array $values = [];

    /**Uploads of the "file" fields [field => TemporaryUploadedFile] */
    public array $files = [];

    public function mount()
    {
        $this->vehicleId = (int) ($this->params['vehicleId'] ?? 0) ?: NULL;
        $this->type = is_string($this->params['type'] ?? NULL) ? $this->params['type'] : NULL;
        $this->recordId = (int) ($this->params['recordId'] ?? 0) ?: NULL;

        $definition = $this->definition();
        if (!AclService::current()->can(VehicleFieldsForm::EDIT_PERMISSION)) {
            $this->problem = translator('You are not allowed to change the vehicle info!');
        } elseif ($this->vehicleId === NULL || !CompanyVehicle::whereKey($this->vehicleId)->exists()) {
            $this->problem = translator('Vehicle not found!');
        } elseif ($definition === NULL) {
            $this->problem = translator('This list is not used by the company.');
        }
        if ($this->problem !== NULL) return;

        if ($this->recordId !== NULL) {
            $record = CompanyVehicleRecord::where('vehicle_id', $this->vehicleId)->where('type', $this->type)->find($this->recordId);
            if ($record === NULL) {
                $this->problem = translator('The entry does not exist.');
                return;
            }
            $this->values = GetVehicleRecordsService::formValues($record, $definition);
            return;
        }

        /**New entry: today as the date, the first state, the last km of the vehicle */
        foreach ($definition['fields'] as $field => $fieldDefinition) {
            if ($fieldDefinition['type'] === 'file') continue;
            $this->values[$field] = match (TRUE) {
                $fieldDefinition['type'] === 'switch' => FALSE,
                $fieldDefinition['column'] === 'date' && $fieldDefinition['required'] => now()->format('Y-m-d'),
                $fieldDefinition['column'] === 'state' && is_array($fieldDefinition['options']) => (string) ($fieldDefinition['options'][0] ?? ''),
                default => '',
            };
        }
    }

    private function definition(): ?array
    {
        return $this->type === NULL ? NULL : app(VehicleFieldsConfigService::class)->visibleRecord($this->type);
    }

    /**Check a picked file right away (it is saved with the entry) */
    public function updatedFiles($value, $field): void
    {
        $this->validateOnly('files.' . $field, ['files.' . $field => ['file', 'mimes:' . ManageVehicleRecordService::FILE_MIMES, 'max:' . ManageVehicleRecordService::FILE_MAX_KB]], [], ['files.' . $field => translator('File')]);
    }

    public function save()
    {
        if ($this->problem !== NULL) return $this->showException($this->problem);
        if (!AclService::current()->can(VehicleFieldsForm::EDIT_PERMISSION)) return $this->showException(translator('You are not allowed to change the vehicle info!'));

        $service = (new ManageVehicleRecordService())->save((int) $this->vehicleId, (string) $this->type, $this->recordId, array_merge($this->values, $this->files));
        if (!$service->getResponseStatus()) return $this->showException($service->getResponse()['message']);

        $this->js("window.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape' }))");
        $this->dispatch(VehicleRecords::CHANGED_EVENT, type: $this->type);
        if ($this->type === 'service') $this->dispatch(VehicleFieldsForm::REFRESH_EVENT);
        $this->notifyMe($service->getResponse()['message']);
    }

    public function render()
    {
        $definition = $this->problem === NULL ? $this->definition() : NULL;
        $options = [];
        $existingFiles = [];
        if ($definition !== NULL) {
            foreach ($definition['fields'] as $field => $fieldDefinition) {
                if ($fieldDefinition['type'] === 'select') {
                    $current = $this->values[$field] ?? '';
                    $options[$field] = VehicleFieldOptions::forSelect($fieldDefinition['options'], $current !== '' ? [$current] : []);
                }
            }
            if ($this->recordId !== NULL) {
                $data = (array) (CompanyVehicleRecord::where('vehicle_id', $this->vehicleId)->find($this->recordId)?->data ?? []);
                foreach ($definition['fields'] as $field => $fieldDefinition) {
                    if ($fieldDefinition['type'] === 'file' && isset($data[$field]['name'])) $existingFiles[$field] = $data[$field]['name'];
                }
            }
        }

        return view('livewire.modules.assets.components.vehicle-record-modal', [
            'definition'    => $definition,
            'options'       => $options,
            'existingFiles' => $existingFiles,
            'vehicleLabel'  => $this->vehicleId ? CompanyVehicle::find($this->vehicleId, ['id', 'car_plates', 'brand', 'model'])?->label() : NULL,
        ]);
    }
}

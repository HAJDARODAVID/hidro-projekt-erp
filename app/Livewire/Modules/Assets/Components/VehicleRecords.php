<?php

namespace App\Livewire\Modules\Assets\Components;

use Livewire\Attributes\On;
use Livewire\Attributes\Locked;
use App\Livewire\LivewireController;
use Illuminate\Support\Facades\Storage;
use App\Services\Application\Acl\AclService;
use App\Models\Assets\Vehicles\CompanyVehicleRecord;
use App\Services\Assets\Vehicles\GetVehicleRecordsService;
use App\Services\Assets\Vehicles\ManageVehicleRecordService;

/**
 * Assets -> Vehicle info: one list of a vehicle (service history, deadlines, documents, fuel, fines, ...),
 * VehicleFieldsConfigService::RECORDS as the company customized it. Newest first, GetVehicleRecordsService::LIMIT at once.
 *
 * New / edit: the global modal "vehicle-record" (VehicleRecordModal). Delete and the files are handled here.
 * Adding, changing and deleting need the ACL permission assets.vehicles.edit (checked again on every action);
 * the files can be downloaded by everyone who sees the vehicle.
 */
class VehicleRecords extends LivewireController
{
    /**Sent after an entry was saved / deleted: the list of that type refreshes (and the overview / costs) */
    public const CHANGED_EVENT = 'vehicle-records-changed';

    #[Locked]
    public int $vehicleId;

    /**The list: a key of VehicleFieldsConfigService::RECORDS */
    #[Locked]
    public string $type;

    /**Can the user add / change / delete entries? Only for the view, the actions check again. */
    #[Locked]
    public bool $canEdit = FALSE;

    /**How many entries are shown */
    public int $limit = GetVehicleRecordsService::LIMIT;

    public function mount()
    {
        $this->canEdit = AclService::current()->can(VehicleFieldsForm::EDIT_PERMISSION);
    }

    /**An entry was saved / deleted (render() reads the list again) */
    #[On(self::CHANGED_EVENT)]
    public function refreshList(): void
    {
    }

    public function showMore(): void
    {
        $this->limit += GetVehicleRecordsService::LIMIT;
    }

    public function deleteRecord($recordId)
    {
        if (!AclService::current()->can(VehicleFieldsForm::EDIT_PERMISSION)) return $this->showException(translator('You are not allowed to change the vehicle info!'));

        $service = (new ManageVehicleRecordService())->delete($this->vehicleId, (int) $recordId);
        if (!$service->getResponseStatus()) return $this->showException($service->getResponse()['message']);

        $this->dispatch(self::CHANGED_EVENT, type: $this->type);
        $this->notifyMe($service->getResponse()['message']);
    }

    /**
     * Download the file of an entry (a "file" field).
     */
    public function download($recordId, $field)
    {
        $record = CompanyVehicleRecord::where('vehicle_id', $this->vehicleId)->where('type', $this->type)->find((int) $recordId);
        $file = $record?->data[(string) $field] ?? NULL;
        if (!is_array($file) || empty($file['path']) || !Storage::disk('local')->exists($file['path'])) {
            return $this->showException(translator('The file does not exist.'));
        }
        return Storage::disk('local')->download($file['path'], $file['name'] ?? basename($file['path']));
    }

    public function render()
    {
        $list = GetVehicleRecordsService::rows($this->vehicleId, $this->type, $this->limit);
        $definition = $list['definition'];

        /**Columns: the fields marked "list"; a state field is shown as the badge */
        $columns = [];
        $stateField = NULL;
        foreach ($definition['fields'] ?? [] as $field => $fieldDefinition) {
            if (($fieldDefinition['column'] ?? NULL) === 'state') $stateField = $field;
            if ($fieldDefinition['list']) $columns[$field] = $fieldDefinition;
        }
        if ($this->type === 'fuel') $columns['consumption'] = ['type' => 'number', 'label' => 'L/100 km', 'column' => NULL];
        $showStateColumn = $stateField === NULL && collect($list['rows'])->whereNotNull('look')->isNotEmpty();

        return view('livewire.modules.assets.components.vehicle-records', [
            'definition'      => $definition,
            'rows'            => $list['rows'],
            'total'           => $list['total'],
            'columns'         => $columns,
            'stateField'      => $stateField,
            'showStateColumn' => $showStateColumn,
        ]);
    }
}

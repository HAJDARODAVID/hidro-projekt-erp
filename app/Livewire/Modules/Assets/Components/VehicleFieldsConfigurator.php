<?php

namespace App\Livewire\Modules\Assets\Components;

use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Illuminate\Support\Facades\File;
use App\Livewire\LivewireController;
use App\Services\Application\Acl\AclService;
use App\Services\Application\CustomizeService;
use App\Services\Config\VehicleFieldsConfigService;
use App\Services\Assets\Vehicles\VehicleFieldOptions;

class VehicleFieldsConfigurator extends LivewireController
{
    /**Event sent to Vehicle info after the file is saved */
    public const SAVED_EVENT = 'vehicle-fields-saved';

    /**Types whose options are a list */
    private const OPTION_TYPES = ['select', 'checks'];

    /**Tabs of the draft: [tab => ['visible' => bool, 'label' => string]] */
    public $tabRows = [];

    /**Catalog fields of the draft: [field => ['visible', 'label', 'required', 'tab', 'options' => text | NULL]] */
    public $fieldRows = [];

    /**The company's own fields: [field => ['visible', 'label', 'required', 'tab', 'type', 'group', 'options']] */
    public $customRows = [];

    /**Lists of the draft: [type => ['visible', 'label', 'fields' => [field => ['visible', 'label', 'options' => text | NULL]]]] */
    public $recordRows = [];

    /**Form of a new own field */
    public $newCustom = ['key' => '', 'label' => '', 'type' => 'text', 'tab' => 'basic', 'group' => ''];

    /**Open options editor: the path of the row ("fieldRows.category", "customRows.x", "recordRows.service.fields.serviceType"), NULL = none */
    public ?string $optionsOpen = NULL;

    /**Selected tab of the preview */
    public $previewTab = 'basic';

    /**Preview: show the hidden tabs / fields / lists too (dimmed) */
    public $previewShowHidden = FALSE;

    /**The draft differs from the file */
    public $dirty = FALSE;

    /**The company's file as it was loaded (base for the parts without UI) */
    #[Locked]
    public $original = [];

    /**The company's file can't be read (invalid JSON): saving would overwrite it, so it is blocked */
    #[Locked]
    public ?string $loadError = NULL;

    /**Params passed in from the global modal, none needed */
    public array $params = [];

    /**Super admin? Checked again on every action. */
    #[Locked]
    public bool $allowed = FALSE;

    public function mount()
    {
        $this->setTabs([
            'configurator' => translator('Configurator'),
            'preview'      => translator('Preview'),
        ]);
        $this->allowed = $this->isAllowed();
        if ($this->allowed) $this->loadDraft();
    }

    private function isAllowed(): bool
    {
        return AclService::current()->isSuperAdmin();
    }

    private function fieldsService(): VehicleFieldsConfigService
    {
        return app(VehicleFieldsConfigService::class);
    }

    /**
     * Fill the draft rows from the company's file.
     */
    public function loadDraft(): void
    {
        if (!$this->isAllowed()) return;

        $this->loadError = NULL;
        try {
            $this->original = CustomizeService::get(VehicleFieldsConfigService::CUSTOMIZE_FILE) ?? [];
        } catch (\Throwable $th) {
            $this->original = [];
            $this->loadError = $th->getMessage();
        }

        $visible = $this->fieldsService()->visibleFields($this->original);

        $this->tabRows = [];
        foreach (VehicleFieldsConfigService::TABS as $tab => $label) {
            $change = $this->original['tabs'][$tab] ?? NULL;
            $this->tabRows[$tab] = [
                'visible' => $change !== FALSE,
                'label'   => is_array($change) && isset($change['label']) ? (string) $change['label'] : $label,
            ];
        }

        $this->fieldRows = [];
        foreach (VehicleFieldsConfigService::CATALOG as $field => [$no, $tab, $group, $type, $label, $options]) {
            $change = is_array($this->original['fields'][$field] ?? NULL) ? $this->original['fields'][$field] : [];
            $this->fieldRows[$field] = [
                'visible'  => isset($visible[$field]),
                'label'    => (string) ($visible[$field]['label'] ?? $change['label'] ?? $label),
                'required' => (bool) ($visible[$field]['required'] ?? $change['required'] ?? $this->defaultRequired($field)),
                'tab'      => (string) ($visible[$field]['tab'] ?? $change['tab'] ?? $tab),
                'options'  => is_array($options) ? $this->optionsToText($change['options'] ?? $options) : NULL,
            ];
        }

        $this->customRows = [];
        foreach ((array) ($this->original['custom'] ?? []) as $field => $custom) {
            if (isset(VehicleFieldsConfigService::CATALOG[$field]) || !is_array($custom)) continue;
            $this->customRows[$field] = [
                'visible'  => ($this->original['fields'][$field] ?? NULL) !== FALSE,
                'label'    => (string) ($custom['label'] ?? $field),
                'required' => (bool) ($custom['required'] ?? FALSE),
                'tab'      => (string) ($custom['tab'] ?? 'basic'),
                'type'     => (string) ($custom['type'] ?? 'text'),
                'group'    => (string) ($custom['group'] ?? ''),
                'options'  => $this->optionsToText($custom['options'] ?? []),
            ];
        }

        $this->recordRows = [];
        foreach (VehicleFieldsConfigService::RECORDS as $type => $record) {
            $change = $this->original['records'][$type] ?? NULL;
            $fieldChanges = is_array($change) ? (array) ($change['fields'] ?? []) : [];
            $fields = [];
            foreach ($record['fields'] as $field => $definition) {
                $fieldChange = $fieldChanges[$field] ?? NULL;
                $options = $definition['options'] ?? NULL;
                $fields[$field] = [
                    'visible' => $fieldChange !== FALSE || !empty($definition['required']),
                    'label'   => is_array($fieldChange) && isset($fieldChange['label']) ? (string) $fieldChange['label'] : $definition['label'],
                    'options' => is_array($options) ? $this->optionsToText(is_array($fieldChange) && is_array($fieldChange['options'] ?? NULL) ? $fieldChange['options'] : $options) : NULL,
                ];
            }
            $this->recordRows[$type] = [
                'visible' => $change !== FALSE,
                'label'   => is_array($change) && isset($change['label']) ? (string) $change['label'] : $record['label'],
                'fields'  => $fields,
            ];
        }

        $this->reset('newCustom', 'previewShowHidden', 'optionsOpen');
        $this->previewTab = 'basic';
        $this->dirty = FALSE;
    }

    private function defaultRequired(string $field): bool
    {
        return in_array($field, VehicleFieldsConfigService::CORE_FIELDS, TRUE);
    }

    /* ---------------- Options (select / checks) ---------------- */

    /**
     * Clean list of options: trimmed, no blanks, no duplicates, cut to the max. length and count.
     *
     * @param array|string|null $options list, or text with one option per line
     * @param array $problems filled with what was changed (for the notification)
     */
    private function cleanOptions($options, array &$problems = []): array
    {
        if (is_string($options)) $options = preg_split('/\r\n|\r|\n/', $options);
        $maxLength = VehicleFieldsConfigService::OPTION_MAX_LENGTH;

        $clean = [];
        foreach ((array) $options as $option) {
            if (!is_scalar($option)) continue;
            $option = trim(preg_replace('/\s+/u', ' ', (string) $option));
            if ($option === '') continue;
            if (mb_strlen($option) > $maxLength) {
                $option = rtrim(mb_substr($option, 0, $maxLength));
                $problems['length'] = translator('Options longer than') . " $maxLength " . translator('characters were cut.');
            }
            if (in_array($option, $clean, TRUE)) {
                $problems['duplicate'] = translator('Duplicate options were removed.');
                continue;
            }
            $clean[] = $option;
        }
        if (count($clean) > VehicleFieldsConfigService::OPTIONS_MAX) {
            $clean = array_slice($clean, 0, VehicleFieldsConfigService::OPTIONS_MAX);
            $problems['count'] = translator('Only the first') . ' ' . VehicleFieldsConfigService::OPTIONS_MAX . ' ' . translator('options are kept.');
        }
        return $clean;
    }

    private function optionsToText($options): string
    {
        return implode("\n", $this->cleanOptions($options));
    }

    /**
     * The catalog's options of an options path, NULL when the path has no editable list.
     *
     * @param string $path "fieldRows.{field}" | "customRows.{field}" | "recordRows.{type}.fields.{field}"
     */
    private function defaultOptions(string $path): ?array
    {
        $parts = explode('.', $path);
        if ($parts[0] === 'fieldRows' && count($parts) === 2) {
            $options = VehicleFieldsConfigService::CATALOG[$parts[1]][5] ?? NULL;
            return is_array($options) ? $options : NULL;
        }
        if ($parts[0] === 'recordRows' && count($parts) === 4 && $parts[2] === 'fields') {
            $options = VehicleFieldsConfigService::RECORDS[$parts[1]]['fields'][$parts[3]]['options'] ?? NULL;
            return is_array($options) ? $options : NULL;
        }
        return NULL;
    }

    /**The row of an options path (by reference), NULL when it doesn't exist */
    private function &optionsRow(string $path): ?array
    {
        $null = NULL;
        $parts = explode('.', $path);
        if ($parts[0] === 'fieldRows' && count($parts) === 2 && isset($this->fieldRows[$parts[1]])) return $this->fieldRows[$parts[1]];
        if ($parts[0] === 'customRows' && count($parts) === 2 && isset($this->customRows[$parts[1]])) return $this->customRows[$parts[1]];
        if ($parts[0] === 'recordRows' && count($parts) === 4 && isset($this->recordRows[$parts[1]]['fields'][$parts[3]])) return $this->recordRows[$parts[1]]['fields'][$parts[3]];
        return $null;
    }

    /**Open / close the options editor of a row */
    public function toggleOptions($path): void
    {
        $path = (string) $path;
        if ($this->optionsRow($path) === NULL) return;
        $this->optionsOpen = $this->optionsOpen === $path ? NULL : $path;
    }

    /**Options of a catalog field / list field back to the catalog's list */
    public function resetOptions($path): void
    {
        if (!$this->isAllowed()) return;
        $defaults = $this->defaultOptions((string) $path);
        $row = &$this->optionsRow((string) $path);
        if ($defaults === NULL || $row === NULL) return;
        $row['options'] = implode("\n", $defaults);
        $this->dirty = TRUE;
    }

    /**
     * Visible fields with a list that is empty can't be filled in: saving is refused.
     *
     * @return array labels
     */
    private function fieldsWithoutOptions(): array
    {
        $empty = [];
        foreach ($this->fieldRows as $field => $row) {
            if ($row['options'] !== NULL && $row['visible'] && trim($row['options']) === '') $empty[] = $row['label'] ?: $field;
        }
        foreach ($this->customRows as $field => $row) {
            if (in_array($row['type'], self::OPTION_TYPES, TRUE) && $row['visible'] && trim((string) $row['options']) === '') $empty[] = $row['label'] ?: $field;
        }
        foreach ($this->recordRows as $type => $record) {
            if (!$record['visible']) continue;
            foreach ($record['fields'] as $field => $row) {
                if ($row['options'] !== NULL && $row['visible'] && trim($row['options']) === '') $empty[] = ($record['label'] ?: $type) . ': ' . ($row['label'] ?: $field);
            }
        }
        return $empty;
    }

    /**
     * Turn the draft into the customize format. Only differences to the catalogs are written.
     *
     * @param bool $everythingVisible TRUE = ignore "hidden" (for the preview with the hidden parts)
     */
    public function buildConfig(bool $everythingVisible = FALSE): array
    {
        $original = $this->original;
        $config = [];

        /**Tabs */
        $tabs = [];
        foreach ($this->tabRows as $tab => $row) {
            $default = VehicleFieldsConfigService::TABS[$tab] ?? NULL;
            if ($default === NULL) continue;
            if (!$row['visible'] && !$everythingVisible && !in_array($tab, VehicleFieldsConfigService::CORE_TABS, TRUE)) {
                $tabs[$tab] = FALSE;
            } elseif (trim((string) $row['label']) !== '' && trim((string) $row['label']) !== $default) {
                $tabs[$tab] = ['label' => trim((string) $row['label'])];
            }
        }

        /**Catalog fields (an "only" list of the file is written as hidden fields) */
        $fields = [];
        foreach ($this->fieldRows as $field => $row) {
            $catalog = VehicleFieldsConfigService::CATALOG[$field] ?? NULL;
            if ($catalog === NULL) continue;
            $isCore = in_array($field, VehicleFieldsConfigService::CORE_FIELDS, TRUE);
            if (!$row['visible'] && !$isCore && !$everythingVisible) {
                $fields[$field] = FALSE;
                continue;
            }
            /**Keep what has no UI here (help) */
            $change = is_array($original['fields'][$field] ?? NULL) ? $original['fields'][$field] : [];
            unset($change['label'], $change['required'], $change['tab'], $change['options']);
            $label = trim((string) $row['label']);
            if ($label !== '' && $label !== $catalog[4]) $change['label'] = $label;
            if (!$isCore && (bool) $row['required'] !== $this->defaultRequired($field)) $change['required'] = (bool) $row['required'];
            if ($row['tab'] !== $catalog[1] && VehicleFieldsConfigService::isFieldTab($row['tab'])) $change['tab'] = $row['tab'];
            if ($row['options'] !== NULL) {
                $options = $this->cleanOptions($row['options']);
                if ($options !== $catalog[5]) $change['options'] = $options;
            }
            if (!empty($change)) $fields[$field] = $change;
        }

        /**The company's own fields */
        $custom = [];
        foreach ($this->customRows as $field => $row) {
            $definition = is_array($original['custom'][$field] ?? NULL) ? $original['custom'][$field] : [];
            $definition = array_merge($definition, [
                'tab'   => $row['tab'],
                'label' => trim((string) $row['label']) !== '' ? trim((string) $row['label']) : $field,
                'type'  => $row['type'],
            ]);
            if (trim((string) $row['group']) !== '') $definition['group'] = trim((string) $row['group']);
            else unset($definition['group']);
            if ($row['required']) $definition['required'] = TRUE;
            else unset($definition['required']);
            if (in_array($row['type'], self::OPTION_TYPES, TRUE)) $definition['options'] = $this->cleanOptions((string) $row['options']);
            else unset($definition['options']);
            $custom[$field] = $definition;
            if (!$row['visible'] && !$everythingVisible) $fields[$field] = FALSE;
        }

        /**Lists */
        $records = [];
        foreach ($this->recordRows as $type => $record) {
            $catalog = VehicleFieldsConfigService::RECORDS[$type] ?? NULL;
            if ($catalog === NULL) continue;
            if (!$record['visible'] && !$everythingVisible) {
                $records[$type] = FALSE;
                continue;
            }
            $originalChange = is_array($original['records'][$type] ?? NULL) ? $original['records'][$type] : [];
            $change = [];
            $label = trim((string) $record['label']);
            if ($label !== '' && $label !== $catalog['label']) $change['label'] = $label;
            $fieldChanges = [];
            foreach ($record['fields'] as $field => $row) {
                $definition = $catalog['fields'][$field] ?? NULL;
                if ($definition === NULL) continue;
                if (!$row['visible'] && empty($definition['required']) && !$everythingVisible) {
                    $fieldChanges[$field] = FALSE;
                    continue;
                }
                /**Keep the help of the file */
                $fieldChange = is_array($originalChange['fields'][$field] ?? NULL) ? array_intersect_key($originalChange['fields'][$field], ['help' => TRUE]) : [];
                $fieldLabel = trim((string) $row['label']);
                if ($fieldLabel !== '' && $fieldLabel !== $definition['label']) $fieldChange['label'] = $fieldLabel;
                if ($row['options'] !== NULL) {
                    $options = $this->cleanOptions($row['options']);
                    if ($options !== $definition['options']) $fieldChange['options'] = $options;
                }
                if (!empty($fieldChange)) $fieldChanges[$field] = $fieldChange;
            }
            if (!empty($fieldChanges)) $change['fields'] = $fieldChanges;
            if (!empty($change)) $records[$type] = $change;
        }

        if (!empty($tabs)) $config['tabs'] = $tabs;
        if (!empty($fields)) $config['fields'] = $fields;
        if (!empty($custom)) $config['custom'] = $custom;
        if (!empty($records)) $config['records'] = $records;
        if (!empty($original['order'])) $config['order'] = $original['order'];

        return $config;
    }

    public function updated($property): void
    {
        foreach (['tabRows', 'fieldRows', 'customRows', 'recordRows'] as $rows) {
            if (str_starts_with($property, $rows)) $this->dirty = TRUE;
        }

        /**Options typed in the editor: show them cleaned */
        if (str_ends_with($property, '.options')) {
            $path = substr($property, 0, -strlen('.options'));
            $row = &$this->optionsRow($path);
            if ($row === NULL) return;
            if (str_starts_with($path, 'fieldRows.') && $this->defaultOptions($path) === NULL) {
                $row['options'] = NULL;
                return;
            }
            $problems = [];
            $row['options'] = implode("\n", $this->cleanOptions((string) $row['options'], $problems));
            if (!empty($problems)) $this->notifyMe(implode(' ', $problems), 'warning');
        }

        /**An own field that becomes a select / checks opens its options editor */
        if (preg_match('/^customRows\.([A-Za-z0-9]+)\.type$/', $property, $match) && isset($this->customRows[$match[1]])) {
            if (in_array($this->customRows[$match[1]]['type'], self::OPTION_TYPES, TRUE)) $this->optionsOpen = "customRows.{$match[1]}";
        }
    }

    public function updatedNewCustom($value, $field): void
    {
        if ($field === 'key') $this->newCustom['key'] = $this->customKey((string) $value);
        if ($field === 'label' && trim((string) $this->newCustom['key']) === '') {
            $this->newCustom['key'] = $this->customKey(Str::ascii((string) $value));
        }
    }

    /**Key of an own field: camelCase letters / digits, like the catalog keys */
    private function customKey(string $value): string
    {
        return Str::camel(preg_replace('/[^a-z0-9]+/i', ' ', $value));
    }

    public function addCustomField(): void
    {
        if (!$this->isAllowed()) return;

        $key = $this->customKey((string) $this->newCustom['key']);
        $type = (string) $this->newCustom['type'];
        $tab = (string) $this->newCustom['tab'];

        if ($key === '' || !preg_match('/^[a-z][a-zA-Z0-9]*$/', $key)) {
            $this->showException(translator('The key of the field must start with a letter and have only letters and digits.'));
            return;
        }
        if (isset(VehicleFieldsConfigService::CATALOG[$key]) || isset($this->customRows[$key])) {
            $this->showException(translator('A field with this key exists already!'));
            return;
        }
        if (!in_array($type, VehicleFieldsConfigService::FIELD_TYPES, TRUE) || !VehicleFieldsConfigService::isFieldTab($tab)) {
            $this->showException(translator('Unknown type or tab!'));
            return;
        }

        $this->customRows[$key] = [
            'visible'  => TRUE,
            'label'    => trim((string) $this->newCustom['label']) !== '' ? trim((string) $this->newCustom['label']) : $key,
            'required' => FALSE,
            'tab'      => $tab,
            'type'     => $type,
            'group'    => trim((string) $this->newCustom['group']),
            'options'  => '',
        ];
        $this->reset('newCustom');
        $this->dirty = TRUE;
        if (in_array($type, self::OPTION_TYPES, TRUE)) $this->optionsOpen = "customRows.$key";
    }

    public function removeCustomField($field): void
    {
        if (!$this->isAllowed()) return;
        unset($this->customRows[$field]);
        $this->dirty = TRUE;
    }

    /**
     * Write the draft to customize/{company}/vehicle_fields.json.
     * The values already saved (vehicles, entries) stay in the database.
     */
    public function save(): void
    {
        if (!$this->isAllowed()) {
            $this->showException(translator('Only a super admin can customize the vehicle fields!'));
            return;
        }
        if ($this->loadError !== NULL) {
            $this->showException(translator('The customization file is not valid JSON, fix it by hand first.'));
            return;
        }
        $withoutOptions = $this->fieldsWithoutOptions();
        if (!empty($withoutOptions)) {
            $this->showException(translator('These fields need at least one option') . ': ' . implode(', ', $withoutOptions));
            return;
        }

        $path = $this->fieldsService()->companyFilePath();
        $config = ['$comment' => $this->original['$comment'] ?? $this->fileComment($path)] + $this->buildConfig();
        $json = json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;

        try {
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $json);
        } catch (\Throwable $th) {
            $this->showException(translator('The customization file could not be saved') . ': ' . $th->getMessage());
            return;
        }

        $this->loadDraft();
        $this->dispatch(self::SAVED_EVENT);
        $this->notifyMe(translator('The customization of the vehicle fields is saved.'));
    }

    /**The $comment of the file: kept from the file, a new one otherwise */
    private function fileComment(string $path): string
    {
        $data = File::exists($path) ? json_decode((string) File::get($path), TRUE) : NULL;
        return (string) ($data['$comment'] ?? CustomizeService::currentCompany() . '. Format: customize/README.md, example: customize/_example/vehicle_fields.json');
    }

    public function selectPreviewTab($tab): void
    {
        $this->previewTab = (string) $tab;
    }

    public function render()
    {
        $data = [];

        if ($this->allowed) {
            $service = $this->fieldsService();
            $config = $this->buildConfig();
            $draft = $service->resolve($config);
            $shown = $this->previewShowHidden ? $service->resolve($this->buildConfig(TRUE)) : $draft;

            $visibleFields = [];
            foreach ($draft['fields'] as $fields) $visibleFields += $fields;
            $visibleRecords = [];
            foreach ($draft['records'] as $records) $visibleRecords += $records;

            $previewTabs = $shown['tabs'];
            if (!array_key_exists($this->previewTab, $previewTabs)) $this->previewTab = 'basic';

            /**Preview: the fields of the tab by group, with example options for the workers / sites */
            $previewGroups = [];
            foreach ($shown['fields'][$this->previewTab] ?? [] as $field => $definition) $previewGroups[$definition['group']][$field] = $definition;

            $data = [
                'config'         => $config,
                'warnings'       => $draft['warnings'],
                'json'           => json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'previewTabs'    => $previewTabs,
                'previewGroups'  => $previewGroups,
                'previewRecords' => $shown['records'][$this->previewTab] ?? [],
                'hiddenTabs'     => array_keys(array_diff_key($shown['tabs'], $draft['tabs'])),
                'hiddenFields'   => array_keys(array_diff_key(array_merge(...array_values($shown['fields']) ?: [[]]), $visibleFields)),
                'visibleRecords' => $visibleRecords,
                'fieldCount'     => count($visibleFields),
                'company'        => CustomizeService::currentCompany(),
                'companyFile'    => str_replace([base_path() . DIRECTORY_SEPARATOR, '\\'], ['', '/'], $service->companyFilePath()),
                'exampleOptions' => ['workers' => [translator('Example worker')], 'sites' => [translator('Example construction site')]],
            ];
        }

        return view('livewire.modules.assets.components.vehicle-fields-configurator', $data + [
            'allTabs'      => VehicleFieldsConfigService::TABS,
            'fieldTabs'    => array_filter(VehicleFieldsConfigService::TABS, fn($tab) => VehicleFieldsConfigService::isFieldTab($tab), ARRAY_FILTER_USE_KEY),
            'coreTabs'     => VehicleFieldsConfigService::CORE_TABS,
            'fieldTypes'   => VehicleFieldsConfigService::FIELD_TYPES,
            'catalog'      => VehicleFieldsConfigService::CATALOG,
            'recordsCatalog' => VehicleFieldsConfigService::RECORDS,
            'coreFields'   => VehicleFieldsConfigService::CORE_FIELDS,
            'optionMaxLength' => VehicleFieldsConfigService::OPTION_MAX_LENGTH,
        ]);
    }
}

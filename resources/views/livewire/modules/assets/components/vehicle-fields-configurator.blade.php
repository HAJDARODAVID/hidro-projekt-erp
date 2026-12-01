{{-- Shown in the global modal (config/global-modal.php: vehicle-fields-configurator) --}}
<div>
    @if (!$allowed)
        <div class="text-center py-3"><i>{{ translator('Only a super admin can customize the vehicle fields!') }}</i></div>
    @else
        @php
            $optionsEditor = 'livewire.modules.assets.components.partials.vehicle-field-options-editor';
            $optionsButton = function (?string $options, ?array $defaults, string $path, bool $enabled) use ($optionsOpen) {
                $count = $options === NULL || $options === '' ? 0 : substr_count($options, "\n") + 1;
                $changed = $defaults !== NULL && $options !== implode("\n", $defaults);
                $class = $optionsOpen === $path ? 'btn-primary' : ($count === 0 ? 'btn-outline-danger' : ($changed ? 'btn-outline-primary' : 'btn-light'));
                return '<button type="button" class="btn btn-sm py-0 px-1 no-border-radius d-block mt-1 text-nowrap ' . $class . '" wire:click="toggleOptions(\'' . $path . '\')"'
                    . ($enabled ? '' : ' disabled') . ' title="' . e(translator('Options')) . ($changed ? ' (' . e(translator('changed')) . ')' : '') . '"><i class="bi bi-list-ul"></i> ' . $count . '</button>';
            };
        @endphp
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="small text-muted">
                {{ translator('Company') }}: <b>{{ $company }}</b> &middot; {{ translator('File') }}: <code>{{ $companyFile }}</code>
                &middot; {{ $fieldCount }} {{ translator('fields') }}, {{ count($visibleRecords) }} {{ translator('lists') }}
            </div>
            <div class="ms-auto d-flex align-items-center gap-2">
                @if ($dirty) <small class="text-warning fw-semibold">{{ translator('Not saved') }}</small> @endif
                <x-ui.btn type="lig.sm" icon="arrow-counterclockwise" wClickMethod="loadDraft" title="{{ translator('Discard the changes (load the file again)') }}" />
                <x-ui.btn type="suc.sm" icon="save" wClickMethod="save" text="{{ translator('Save') }}" :disabled="$loadError !== NULL" />
            </div>
        </div>
        <hr>
        <x-ui.card :border=FALSE :noBodyPadding=TRUE loading="selectTab, selectPreviewTab, save, loadDraft, addCustomField, removeCustomField, resetOptions">
            <div class="mb-2">
                <x-ui.nav-tabs :tabs=$tabs :selectedTab=$activeTab py=1 />
            </div>

            @if ($loadError)
                <div class="alert alert-danger py-2 no-border-radius mb-2 small">
                    <b>{{ translator('The file can not be read, saving is blocked') }}:</b> {{ $loadError }}
                </div>
            @endif
            @if (!empty($warnings))
                <div class="alert alert-warning py-2 no-border-radius mb-2 small">
                    <b>{{ translator('Ignored in the customization') }}:</b>
                    <ul class="mb-0">@foreach ($warnings as $warning) <li>{{ $warning }}</li> @endforeach</ul>
                </div>
            @endif

            <div style="max-height: 68vh; overflow-y: auto; overflow-x: hidden">
                @if ($activeTab === 'configurator')
                    {{-- ============ CONFIGURATOR ============ --}}
                    <div class="row g-3">
                        <div class="col-lg-8">
                            {{-- Tabs --}}
                            <h6 class="fw-bold mb-1">{{ translator('Tabs') }}</h6>
                            <table class="table table-sm align-middle mb-3">
                                <thead>
                                    <tr>
                                        <th style="width: 70px">{{ translator('Visible') }}</th>
                                        <th style="width: 160px">{{ translator('Tab') }}</th>
                                        <th>{{ translator('Label') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($tabRows as $tab => $row)
                                        @php $isCoreTab = in_array($tab, $coreTabs, TRUE); @endphp
                                        <tr wire:key="cfg-tab-{{ $tab }}" class="@if (!$row['visible']) text-muted @endif">
                                            <td>
                                                <div class="form-check form-switch m-0">
                                                    <input class="form-check-input" type="checkbox" wire:model.live="tabRows.{{ $tab }}.visible" @disabled($isCoreTab)
                                                        @if ($isCoreTab) title="{{ translator('Core tab, can not be hidden') }}" @endif>
                                                </div>
                                            </td>
                                            <td><code>{{ $tab }}</code></td>
                                            <td><input type="text" class="form-control form-control-sm no-border-radius" placeholder="{{ $allTabs[$tab] }}" wire:model.blur="tabRows.{{ $tab }}.label"></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>

                            {{-- Catalog fields --}}
                            <h6 class="fw-bold mb-1">{{ translator('Fields') }}</h6>
                            <table class="table table-sm align-middle mb-3">
                                <thead>
                                    <tr>
                                        <th style="width: 70px">{{ translator('Visible') }}</th>
                                        <th style="width: 170px">{{ translator('Field') }}</th>
                                        <th style="width: 80px">{{ translator('Type') }}</th>
                                        <th>{{ translator('Label') }}</th>
                                        <th style="width: 170px">{{ translator('Tab') }}</th>
                                        <th style="width: 70px" class="text-center">{{ translator('Required') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @php $lastGroup = NULL; @endphp
                                    @foreach ($fieldRows as $field => $row)
                                        @php
                                            $isCore = in_array($field, $coreFields, TRUE);
                                            $group = $catalog[$field][1] . ' / ' . $catalog[$field][2];
                                        @endphp
                                        @if ($group !== $lastGroup)
                                            <tr class="table-light"><td colspan="6" class="small fw-semibold">{{ translator($allTabs[$catalog[$field][1]]) }} &rsaquo; {{ translator($catalog[$field][2]) }}</td></tr>
                                            @php $lastGroup = $group; @endphp
                                        @endif
                                        <tr wire:key="cfg-field-{{ $field }}" class="@if (!$row['visible']) text-muted @endif">
                                            <td>
                                                <div class="form-check form-switch m-0">
                                                    <input class="form-check-input" type="checkbox" wire:model.live="fieldRows.{{ $field }}.visible" @disabled($isCore)
                                                        @if ($isCore) title="{{ translator('Core field, can not be hidden') }}" @endif>
                                                </div>
                                            </td>
                                            <td>
                                                <code>{{ $field }}</code>
                                                @if ($isCore) <span class="badge bg-secondary no-border-radius">{{ translator('core') }}</span> @endif
                                            </td>
                                            <td>
                                                <small class="text-muted">{{ $catalog[$field][3] }}</small>
                                                @if ($row['options'] !== NULL)
                                                    {!! $optionsButton($row['options'], $catalog[$field][5], "fieldRows.$field", $row['visible']) !!}
                                                @elseif (in_array($catalog[$field][5], ['workers', 'sites'], TRUE))
                                                    <small class="d-block text-muted fst-italic" title="{{ translator('The options come from the database') }}"><i class="bi bi-database"></i> {{ translator($catalog[$field][5]) }}</small>
                                                @endif
                                            </td>
                                            <td><input type="text" class="form-control form-control-sm no-border-radius" placeholder="{{ $catalog[$field][4] }}" wire:model.blur="fieldRows.{{ $field }}.label" @disabled(!$row['visible'])></td>
                                            <td>
                                                <select class="form-select form-select-sm no-border-radius" wire:model.change="fieldRows.{{ $field }}.tab" @disabled(!$row['visible'])>
                                                    @foreach ($fieldTabs as $tab => $tabLabel)
                                                        <option value="{{ $tab }}">{{ $tabRows[$tab]['label'] ?: $tabLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td class="text-center">
                                                <input class="form-check-input" type="checkbox" wire:model.live="fieldRows.{{ $field }}.required" @disabled(!$row['visible'] || $isCore)>
                                            </td>
                                        </tr>
                                        @if ($optionsOpen === "fieldRows.$field" && $row['options'] !== NULL && $row['visible'])
                                            @include($optionsEditor, ['path' => "fieldRows.$field", 'label' => $field, 'colspan' => 6, 'defaults' => $catalog[$field][5], 'maxLength' => $optionMaxLength])
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>

                            {{-- The company's own fields --}}
                            <h6 class="fw-bold mb-1">{{ translator('Own fields of the company') }}</h6>
                            <table class="table table-sm align-middle mb-1">
                                <thead>
                                    <tr>
                                        <th style="width: 70px">{{ translator('Visible') }}</th>
                                        <th style="width: 140px">{{ translator('Field') }}</th>
                                        <th style="width: 110px">{{ translator('Type') }}</th>
                                        <th>{{ translator('Label') }}</th>
                                        <th style="width: 150px">{{ translator('Tab') }}</th>
                                        <th style="width: 150px">{{ translator('Group') }}</th>
                                        <th style="width: 70px" class="text-center">{{ translator('Required') }}</th>
                                        <th style="width: 40px"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($customRows as $field => $row)
                                        <tr wire:key="cfg-custom-{{ $field }}" class="@if (!$row['visible']) text-muted @endif">
                                            <td><div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" wire:model.live="customRows.{{ $field }}.visible"></div></td>
                                            <td><code>{{ $field }}</code></td>
                                            <td>
                                                <select class="form-select form-select-sm no-border-radius" wire:model.change="customRows.{{ $field }}.type">
                                                    @foreach ($fieldTypes as $type) <option value="{{ $type }}">{{ $type }}</option> @endforeach
                                                </select>
                                                @if (in_array($row['type'], ['select', 'checks'], TRUE))
                                                    {!! $optionsButton($row['options'], NULL, "customRows.$field", TRUE) !!}
                                                @endif
                                            </td>
                                            <td><input type="text" class="form-control form-control-sm no-border-radius" wire:model.blur="customRows.{{ $field }}.label"></td>
                                            <td>
                                                <select class="form-select form-select-sm no-border-radius" wire:model.change="customRows.{{ $field }}.tab">
                                                    @foreach ($fieldTabs as $tab => $tabLabel) <option value="{{ $tab }}">{{ $tabRows[$tab]['label'] ?: $tabLabel }}</option> @endforeach
                                                </select>
                                            </td>
                                            <td><input type="text" class="form-control form-control-sm no-border-radius" placeholder="{{ translator('Own fields') }}" wire:model.blur="customRows.{{ $field }}.group"></td>
                                            <td class="text-center"><input class="form-check-input" type="checkbox" wire:model.live="customRows.{{ $field }}.required"></td>
                                            <td>
                                                <x-ui.btn type="dan.sm" icon="trash" wClickMethod="removeCustomField" wClickParam="{{ $field }}" title="{{ translator('Remove the field') }}"
                                                    wire:confirm="{{ translator('Remove the field? Values already saved on vehicles stay in the database.') }}" />
                                            </td>
                                        </tr>
                                        @if ($optionsOpen === "customRows.$field" && in_array($row['type'], ['select', 'checks'], TRUE))
                                            @include($optionsEditor, ['path' => "customRows.$field", 'label' => $field, 'colspan' => 8, 'defaults' => NULL, 'maxLength' => $optionMaxLength])
                                        @endif
                                    @empty
                                        <tr><td colspan="8" class="text-center text-muted py-2"><i>{{ translator('No own fields yet.') }}</i></td></tr>
                                    @endforelse
                                    {{-- New own field --}}
                                    <tr class="table-light">
                                        <td><small class="text-muted">{{ translator('New') }}</small></td>
                                        <td><input type="text" class="form-control form-control-sm no-border-radius" placeholder="{{ translator('key') }}" wire:model.blur="newCustom.key"></td>
                                        <td>
                                            <select class="form-select form-select-sm no-border-radius" wire:model="newCustom.type">
                                                @foreach ($fieldTypes as $type) <option value="{{ $type }}">{{ $type }}</option> @endforeach
                                            </select>
                                        </td>
                                        <td><input type="text" class="form-control form-control-sm no-border-radius" placeholder="{{ translator('Label') }}" wire:model.blur="newCustom.label"></td>
                                        <td>
                                            <select class="form-select form-select-sm no-border-radius" wire:model="newCustom.tab">
                                                @foreach ($fieldTabs as $tab => $tabLabel) <option value="{{ $tab }}">{{ $tabRows[$tab]['label'] ?: $tabLabel }}</option> @endforeach
                                            </select>
                                        </td>
                                        <td><input type="text" class="form-control form-control-sm no-border-radius" placeholder="{{ translator('Group') }}" wire:model.blur="newCustom.group"></td>
                                        <td></td>
                                        <td><x-ui.btn type="suc.sm" icon="plus-lg" wClickMethod="addCustomField" title="{{ translator('Add the field') }}" /></td>
                                    </tr>
                                </tbody>
                            </table>
                            <small class="text-muted d-block mb-3">{{ translator('Help texts and the order inside a tab are kept from the file; change them there.') }}</small>

                            {{-- Lists --}}
                            <h6 class="fw-bold mb-1">{{ translator('Lists') }}</h6>
                            <table class="table table-sm align-middle mb-1">
                                <thead>
                                    <tr>
                                        <th style="width: 70px">{{ translator('Visible') }}</th>
                                        <th style="width: 170px">{{ translator('List / field') }}</th>
                                        <th style="width: 80px">{{ translator('Type') }}</th>
                                        <th>{{ translator('Label') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recordRows as $type => $record)
                                        <tr wire:key="cfg-record-{{ $type }}" class="table-light @if (!$record['visible']) text-muted @endif">
                                            <td><div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" wire:model.live="recordRows.{{ $type }}.visible"></div></td>
                                            <td><code class="fw-bold">{{ $type }}</code> <small class="text-muted">({{ $tabRows[$recordsCatalog[$type]['tab']]['label'] ?: $allTabs[$recordsCatalog[$type]['tab']] }})</small></td>
                                            <td><small class="text-muted">{{ translator('list') }}</small></td>
                                            <td><input type="text" class="form-control form-control-sm no-border-radius fw-semibold" placeholder="{{ $recordsCatalog[$type]['label'] }}" wire:model.blur="recordRows.{{ $type }}.label" @disabled(!$record['visible'])></td>
                                        </tr>
                                        @if ($record['visible'])
                                            @foreach ($record['fields'] as $field => $row)
                                                @php
                                                    $fieldCatalog = $recordsCatalog[$type]['fields'][$field];
                                                    $isRequired = !empty($fieldCatalog['required']);
                                                    $path = "recordRows.$type.fields.$field";
                                                @endphp
                                                <tr wire:key="cfg-record-{{ $type }}-{{ $field }}" class="@if (!$row['visible']) text-muted @endif">
                                                    <td class="ps-3">
                                                        <div class="form-check form-switch m-0">
                                                            <input class="form-check-input" type="checkbox" wire:model.live="recordRows.{{ $type }}.fields.{{ $field }}.visible" @disabled($isRequired)
                                                                @if ($isRequired) title="{{ translator('Required field of the list, can not be hidden') }}" @endif>
                                                        </div>
                                                    </td>
                                                    <td class="ps-3"><code>{{ $field }}</code> @if ($isRequired) <span class="text-danger">*</span> @endif</td>
                                                    <td>
                                                        <small class="text-muted">{{ $fieldCatalog['type'] }}</small>
                                                        @if ($row['options'] !== NULL)
                                                            {!! $optionsButton($row['options'], $fieldCatalog['options'], $path, $row['visible']) !!}
                                                        @elseif (in_array($fieldCatalog['options'] ?? NULL, ['workers', 'sites'], TRUE))
                                                            <small class="d-block text-muted fst-italic"><i class="bi bi-database"></i> {{ translator($fieldCatalog['options']) }}</small>
                                                        @endif
                                                    </td>
                                                    <td><input type="text" class="form-control form-control-sm no-border-radius" placeholder="{{ $fieldCatalog['label'] }}" wire:model.blur="recordRows.{{ $type }}.fields.{{ $field }}.label" @disabled(!$row['visible'])></td>
                                                </tr>
                                                @if ($optionsOpen === $path && $row['options'] !== NULL && $row['visible'])
                                                    @include($optionsEditor, ['path' => $path, 'label' => "$type.$field", 'colspan' => 4, 'defaults' => $fieldCatalog['options'], 'maxLength' => $optionMaxLength])
                                                @endif
                                            @endforeach
                                        @endif
                                    @endforeach
                                </tbody>
                            </table>
                            <small class="text-muted">{{ translator('A hidden list keeps its entries in the database; they show again when the list is switched on.') }}</small>
                        </div>

                        {{-- The file that will be written --}}
                        <div class="col-lg-4">
                            <h6 class="fw-bold mb-1">{{ translator('Result') }} <small class="text-muted fw-normal">({{ $companyFile }})</small></h6>
<pre class="small border bg-light p-2 mb-0" style="position: sticky; top: 0; max-height: 64vh; overflow: auto">{{ empty($config) ? '{}  // ' . translator('no customization: everything is shown') : $json }}</pre>
                        </div>
                    </div>
                @else
                    {{-- ============ PREVIEW ============ --}}
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <ul class="nav nav-tabs no-border-radius flex-fill">
                            @foreach ($previewTabs as $tab => $label)
                                <li class="nav-item no-border-radius">
                                    <button class="nav-link no-border-radius py-1 @if ($tab === $previewTab) active @endif @if (in_array($tab, $hiddenTabs, TRUE)) text-muted text-decoration-line-through @endif"
                                        wire:click="selectPreviewTab('{{ $tab }}')">{{ translator($label) }}</button>
                                </li>
                            @endforeach
                        </ul>
                        <div class="form-check form-switch m-0 text-nowrap">
                            <input class="form-check-input" type="checkbox" id="cfg-preview-hidden" wire:model.live="previewShowHidden">
                            <label class="form-check-label small" for="cfg-preview-hidden">{{ translator('Show the hidden parts') }}</label>
                        </div>
                    </div>

                    <div class="@if (in_array($previewTab, $hiddenTabs, TRUE)) opacity-50 @endif">
                        @if (in_array($previewTab, ['overview', 'mileage'], TRUE))
                            <div class="text-center text-muted py-3"><i>{{ $previewTab === 'overview' ? translator('Calculated from the fields and the lists: picture, key facts, figures, what needs attention, upcoming deadlines.') : translator('The mileage log from the work day reports.') }}</i></div>
                        @endif

                        @foreach ($previewGroups as $group => $fields)
                            <b>{{ translator($group) }}</b>
                            <hr class="m-0 p-0 my-2">
                            <div class="row g-2 mb-3">
                                @foreach ($fields as $field => $definition)
                                    @php
                                        $wide = in_array($definition['type'], ['textarea', 'checks'], TRUE);
                                        $isHidden = in_array($field, $hiddenFields, TRUE);
                                        $previewOptions = is_array($definition['options']) ? array_combine($definition['options'], $definition['options']) : array_combine($exampleOptions[$definition['options']] ?? [], $exampleOptions[$definition['options']] ?? []);
                                    @endphp
                                    <div class="{{ $wide ? 'col-12' : 'col-md-4' }} @if ($isHidden) opacity-50 @endif" wire:key="cfg-preview-{{ $previewTab }}-{{ $field }}">
                                        <div class="d-flex align-items-center gap-1 mb-1">
                                            <label class="small fw-semibold @if ($isHidden) text-decoration-line-through @endif" for="cfg-pv-{{ $field }}">{{ translator($definition['label']) }}@if ($definition['required'])<span class="text-danger">*</span>@endif</label>
                                            @if ($definition['help']) <x-ui.tool-tips :message="translator($definition['help'])" /> @endif
                                            @if ($definition['custom']) <span class="badge bg-info no-border-radius">{{ translator('own') }}</span> @endif
                                            @if ($isHidden) <span class="badge bg-secondary no-border-radius">{{ translator('hidden') }}</span> @endif
                                        </div>
                                        @include('livewire.modules.assets.components.partials.vehicle-field-input', ['id' => 'cfg-pv-' . $field, 'definition' => $definition, 'options' => $previewOptions, 'model' => NULL])
                                    </div>
                                @endforeach
                            </div>
                        @endforeach

                        @foreach ($previewRecords as $type => $record)
                            @php $isHiddenList = !isset($visibleRecords[$type]); @endphp
                            <div class="@if ($isHiddenList) opacity-50 @endif mb-3">
                                <b class="@if ($isHiddenList) text-decoration-line-through @endif">{{ translator($record['label']) }}</b>
                                @if ($isHiddenList) <span class="badge bg-secondary no-border-radius">{{ translator('hidden') }}</span> @endif
                                <hr class="m-0 p-0 my-2">
                                <table class="table table-sm small mb-0">
                                    <thead>
                                        <tr>
                                            @foreach ($record['fields'] as $field => $definition)
                                                @if ($definition['list']) <th class="text-nowrap">{{ translator($definition['label']) }}</th> @endif
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody><tr class="text-muted"><td colspan="{{ count(array_filter(array_column($record['fields'], 'list'))) }}"><i>{{ translator('Entries of the vehicle') }} &middot; {{ translator('in the edit window also') }}: {{ implode(', ', array_map(fn ($definition) => translator($definition['label']), array_filter($record['fields'], fn ($definition) => !$definition['list']))) ?: '—' }}</i></td></tr></tbody>
                                </table>
                            </div>
                        @endforeach

                        @if (empty($previewGroups) && empty($previewRecords) && !in_array($previewTab, ['overview', 'mileage'], TRUE))
                            <div class="text-center py-3"><i>{{ translator('No fields on this tab.') }}</i></div>
                        @endif
                    </div>
                    <hr class="my-2">
                    <small class="text-muted">{{ translator('Example only: nothing typed here is saved.') }}</small>
                @endif
            </div>
        </x-ui.card>
    @endif
</div>

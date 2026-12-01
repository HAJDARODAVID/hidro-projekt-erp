# Assets – Remaster Guide

## Overview

The assets part of the app is rebuilt on the v3 standards used by Employees, Working hours and Payroll: a thin
controller with `module()`, Livewire modules, single-purpose services, ACL permissions and translations.

The module has two tabs:

| Tab | Route name | URL | What it shows |
|---|---|---|---|
| Index (box icon) | `getCompanyAssets` | `/assets/register` | **Company assets register** (`company_assets`): every asset category with values and inspections. The real vehicles, plus example assets until the kill switch removes them. |
| Info vozila | `getVehicleInfo` | `/assets/vehicle-info?vehicle={id}` | One vehicle: editable fields, picture, overview, mileage log. |

The old fleet screens (`/assets/fleet…`, `hp_companyCars` and friends) still work. See [Legacy routes](#4-legacy-routes).

> **No route can be `/assets` itself.** `public/assets` is a real folder (the CSS and JS of the layouts), and
> `public/.htaccess` only sends a request to Laravel when the path is not an existing file or folder. Apache
> therefore answers `/assets` itself with *403 Forbidden* (folder listing is off). That is why the index is
> `/assets/register`. Don't add a route whose path matches a folder or file in `public/`.

**Contents**

1. [Company assets register](#1-company-assets-register)
2. [Vehicles](#2-vehicles)
3. [Permissions](#3-permissions)
4. [Legacy routes](#4-legacy-routes)
5. [Installation](#5-installation)
6. [Files](#6-files)

---

## 1. Company assets register

All the company assets are in **one table, `company_assets`** (model `App\Models\Assets\CompanyAsset`), one row
per asset. A type with its own data gets a **1:1 detail table**. Today that is only vehicles: `company_cars.asset_id`.
Small extras for a category go in the `custom_fields` JSON column.

```text
company_assets   id, inventory_number (unique, automatic), category, name, brand, model, serial_number,
                 status, location, construction_site_id → construction_sites, worker_id → workers,
                 purchase_date, purchase_price, useful_life_years, inspection_type, next_inspection,
                 note, custom_fields (JSON), is_example
company_cars     + asset_id → company_assets (unique)
```

| Category | Key | Examples |
|---|---|---|
| Vehicles | `vehicle` | the real vehicles (company_cars) |
| Construction machinery | `machinery` | mini excavator, crawler excavator, backhoe loader, plate compactor |
| Tools & equipment | `equipment` | pipe laser, PE welding machine, pressure test unit, generator, pump |
| Site equipment | `site` | site containers |
| IT equipment | `it` | laptop, BDE tablet, printer |

### Vehicles in the register

Every vehicle has its asset row. The installer links the existing vehicles, and new vehicles get theirs when they
are created (*New vehicle* modal and the old fleet form, `LinkVehiclesToAssetsService`).

**`company_cars` stays the master of a vehicle's brand, model, purchase price, status and registration.** The
BDE and the old fleet screens write these there, partly with raw queries, so a copy in `company_assets` could not be
kept in sync. These columns therefore stay empty on a vehicle's asset row, and the register reads them from the vehicle:

| Register shows | For a vehicle, from |
|---|---|
| Name, brand, model | `company_cars.brand` / `model` (the asset's `name` wins if it is set) |
| Purchase price | `company_cars.purchase_price` |
| Status | `company_cars.active`: 1 = *In use*, -1 = *Decommissioned* |
| Next inspection | the registration, `company_cars.valid_to` |
| Plates | `company_cars.car_plates`, linked to *Info vozila* |

The asset row holds what `company_cars` doesn't have: inventory number, VIN (`serial_number`), location,
construction site, worker, purchase date, useful life and note. Moving the shared columns out of `company_cars` is
a later step. It needs the BDE, the workday diary and the old screens to read them from `company_assets` first.

### Inventory numbers

Every asset gets an **automatic inventory number** when it is created (`InventoryNumberService`). The numbers follow the
company's rules in `customize/hidro-projekt/asset_inventory_numbers.json`, one pattern per category:

| Category | Pattern | Example |
|---|---|---|
| Vehicles | `{prefix}-{plates}` | plates VŽ-482-TH → `HP-VZ482TH` |
| Construction machinery | `{prefix}-STR-{seq:4}` | `HP-STR-0006` |
| Tools & equipment | `{prefix}-OPR-{seq:4}` | `HP-OPR-0007` |
| Site equipment | `{prefix}-GRD-{seq:4}` | `HP-GRD-0003` |
| IT equipment | `{prefix}-IT-{seq:4}` | `HP-IT-0004` |

- **`{prefix}`** is the company code, `HP`, from `customize/hidro-projekt/company.json` (`CompanyProfileService::code()`).
  There is no companies table yet. When it comes, only `CompanyProfileService` (the code) and
  `CustomizeService::currentCompany()` (which company is active) have to change.
- **`{plates}`** is the plates in upper case, letters and digits only: Č and Ć → C, Đ → D, Š → S, Ž → Z.
- **`{seq:4}`** is the next running number of that pattern, with 4 digits. The example assets count too, so while
  they are there the first real machine is `HP-STR-0006`.
- **A number is never given twice.** A number that is taken gets `-2`, `-3` and so on. Vehicles #6 and #7 both have
  the plates `VŽ-831-NU` (both in use), so they are `HP-VZ831NU` and `HP-VZ831NU-2`.
- **A number is given once.** Changing the plates later doesn't change it, because the number is on the labels and in
  the books.
- A vehicle without plates gets no number. It gets one when `AssignInventoryNumbersService` runs again after the
  plates are entered.
- The file format and all the tokens are in `customize/README.md`. An invalid pattern is ignored and written to the
  log, and the category uses its default (`InventoryNumberService::DEFAULT_RULES`).

The installer `2026_11_30_120005_assign_inventory_numbers.php` gave the existing vehicles their numbers. The numbers in
the example file follow the same rules. The number is shown and searchable in the register, and *Info vozila* shows it in
the overview.

### Example data and the kill switch

So the register shows more than the vehicles until the real assets are entered, the installer loads
**16 example assets** from `database/examples/company_assets.json` (machinery, tools, site equipment, IT) with
**`is_example = 1`**. They are marked **Example** in the register, and the banner shows how many there are.
The example file has no vehicles, because the register shows the real ones. Assignment to a worker is a real link
now, so the example assets are not assigned to anybody.

**Kill switch** (`RemoveExampleAssetsService`): deletes every asset with `is_example = 1`, all at once. Real assets
and the vehicles are not touched.

- **In the app**: the **Remove example data** button in the banner, with a confirmation. Only super admins see it,
  and the action checks this again.
- **On the server**: `php artisan assets:remove-example-data` (asks first; `--force` skips the question).

The example installer runs **once per environment**, so a deploy doesn't bring the example data back after the kill
switch. It also runs on dev and production at the next deploy. When the example data isn't needed anywhere any
more, delete `installers/auto-installations/2026_11_30_120004_company_assets_example_data.php`,
`database/examples/company_assets.json` and `ImportExampleAssetsService`.

`ImportExampleAssetsService` matches rows by inventory number. A real asset (`is_example = 0`) with the same number
is never overwritten or turned into an example.

| Status | Key |
|---|---|
| In use | `in-use` |
| In storage | `storage` |
| In service | `service` |
| Decommissioned | `decommissioned` |

**Computed values** (`CompanyAssetDto`):

- **Book value**: straight-line depreciation, `purchase_price × (1 − years since purchase / useful_life_years)`,
  never below 0. Decommissioned = 0. No useful life = the purchase price.
- **Inspection status** from `next_inspection`: `valid`, `due-soon` (within 30 days), `expired` or `no-expiry`.
  These are the same states and the same badge as the worker certificates. A decommissioned asset has none.

The inspection dates in the example file are fixed dates around 30.11.2026, so as time passes more of them show as expired.

The register (`GetCompanyAssetsService`) loads all assets with their vehicle, worker and construction site (one query
each) and filters them in PHP. That is fine for a few hundred assets. Move the filters into the query when there
are more. There is no screen to add or edit non-vehicle assets yet. That is the next step for the register.

---

## 2. Vehicles

Vehicles stay in the `company_cars` table, so the BDE, the workday diary and the mileage keep working as before.
The new code uses `App\Models\Assets\Vehicles\CompanyVehicle`. The old `CompanyCarsModel` reads the same table.

There is no separate vehicles table. The register (*Index* tab, category *Vehicles*) lists every vehicle with its
plates, registration and value, and the plates open the vehicle in *Info vozila*.

### Vehicle info tab

Built like *Employees → Info radnika*: a vehicle list on the left (search, *Show decommissioned* switch) and the
selected vehicle on the right. The card header has the title, then the tabs; on the right the gear (super admin,
the configurator) and the **Decommission / Back in use** button (global modal `change-vehicle-status`,
`ChangeVehicleStatus`, params `vehicleId`).

Everything on the right comes from `VehicleFieldsConfigService` and can be customized per company (see
*Customizing the fields* below):

| Tab | What it shows |
|---|---|
| **Overview** (`overview`) | picture, status and key facts, figures (current mileage, km this year, next service, average consumption, costs this year, book value), *Needs attention*, *Upcoming deadlines* |
| **Basic info** (`basic`) | identification (plates, VIN, brand, model, category, registration, ...), technical data, notes |
| **Assignment & equipment** (`assignment`) | driver, responsible person, construction site, cost centre, keys and cards; lists *Drivers so far*, *Equipment in the vehicle* |
| **Deadlines & documents** (`deadlines`) | lists *Deadlines* (insurance, fire extinguisher, first aid kit, ...) and *Documents* (uploaded files) |
| **Service & tyres** (`service`) | service plan; lists *Service history*, *Reported defects*, *Tyres* |
| **Mileage log** (`mileage`) | the start and end km from the work day reports (unchanged) |
| **Fuel & costs** (`costs`) | costs of a year by category, cost per km, consumption; purchase, financing, depreciation; list *Fuel log* |
| **Damage & fines** (`damage`) | lists *Damage and accidents*, *Traffic fines* |

**Fields** (`VehicleFieldsForm`) save themselves when they change, as in the worker basic info. Numbers may be typed
the Croatian way (`12.500,50`, `30.000`); in a whole-number field a comma is a decimal point, so `1,5` is refused.
The fields of the *new vehicle* modal (plates, brand, model, registration, date of production, purchase price, last
service, service interval) keep their rules (`VehicleFields`): plates already used by another vehicle in use are
refused (`VŽ-123-AB`, `VŽ 123 AB` and `vž123ab` count as the same plates). Driver, construction site, home base,
notes, purchase date and useful life are saved on the `company_assets` row of the vehicle (the register uses them),
everything else on `company_cars`. Driver and responsible person list the employed workers, the construction site
the contracted and active sites (a saved worker or site always stays in the list).

**Lists** (`VehicleRecords`, one per list, newest first, 50 at a time) are stored in `company_vehicle_records`
(`CompanyVehicleRecord`): one row per entry, `type` = the list. The values that are sorted or added up have a column
(`date`, `due_at`, `km`, `amount`, `state`), the rest is in `data` (JSON). *New* and the pencil open the global modal
`vehicle-record` (`VehicleRecordModal`, params `vehicleId`, `type`, `recordId`). Rules worth knowing:

- **Deadlines**: the newest entry of each kind is the current one; the older ones are shown as *Replaced*.
  Renewing = a new entry. The registration itself stays the *Registration valid until* field.
- **States**: a date decides (expired / due within 30 days / valid, the same rule as the registration), or the
  state option (`GetVehicleRecordsService::STATE_LOOKS`: *Open*, *In progress*, *Replace soon*, *Missing*, ...).
  Options a company adds itself are shown grey.
- **Service** with *Resets the service interval* becomes the last service of the vehicle (km and date), unless the
  vehicle has a newer one. The next service is `last_service_at + service_every` **or**
  `last_service_date + service_every_months`, whichever comes first.
- **Fuel**: L/100 km of a fill = its litres over the km since the fill before; the average of a year = the litres
  after the first fill over the km between the first and the last fill.
- **Costs** (`GetVehicleRecordsService::costs()`): the `amount` of the entries of a year, by category: fuel, each
  service type, each deadline kind, damage (what the company pays, e.g. the kasko deductible) and fines the company
  pays. A fine paid by the driver has no amount. Cost per km uses the km of the mileage log (this year only).
- **Documents**: one file per entry (PDF, pictures, Word / Excel, up to 10 MB), saved on the local disk in
  `storage/app/vehicle-documents/{vehicle}/` under a random name, downloaded through the list (everyone who sees the
  vehicle), deleted with the entry. Include that folder in the backups.

**Picture** (Overview): jpg, png or webp, up to 5 MB, into `public/images/assets/cars`, the folder the old screen
uses. The web server needs write access to that folder (see `ToDo`).

The current mileage is the **newest** mileage entry, not the highest: old entries have typos such as 2,650,850 km
(the same rule as the BDE). Suspicious mileage entries (end lower than start, a value missing, more than 1,500 km in
a day) are shown in red and left out of the total.

### Customizing the fields

`customize/{company}/vehicle_fields.json`, written by hand or by the **configurator** (gear in the card header, super
admin only, global modal `vehicle-fields-configurator`, `VehicleFieldsConfigurator`). It can:

- hide or rename tabs;
- hide, rename, move or make required the catalog fields, and change the options of a list field (category, fuel,
  deadline kinds, equipment items, service types, ...);
- add own fields of the company (saved in `company_cars.custom_fields`);
- hide or rename the lists and their fields.

The *Preview* tab shows the page as the draft would. The format is the one of `workplace_fields.json` plus
`records`; see `customize/README.md` and `customize/_example/vehicle_fields.json`.

Can't be hidden: the *Overview* and *Basic info* tabs, the core fields (plates, brand, model, registration) and the
required fields of a list. Values already saved stay in the database when a field, an option or a list is hidden.

**New vehicle**: the green button above the vehicle list opens the global modal `create-vehicle` (`CreateVehicleModal`).
Plates, brand, model and registration are required, as in the old form.

**Decommission**: sets `active = -1`. The vehicle can no longer be picked in the workday diary or the BDE, and its
mileage log is kept. *Back in use* is refused when another vehicle in use has the same plates.

---

## 3. Permissions

| Key | Name | Guards |
|---|---|---|
| `assets.vehicles.create` | Create new vehicle | the *New vehicle* button and `CreateVehicleModal::create()` |
| `assets.vehicles.edit` | Edit vehicle info | every field, the entries of the lists (new / edit / delete) and the picture |
| `assets.vehicles.status` | Decommission / reactivate vehicle | the status button in the header (disabled without it) and `ChangeVehicleStatus::changeStatus()` |

Every permission is checked again in the Livewire action, not only on the button. Super admins have all of them.
**No role is shipped**: give the permissions to a role (e.g. a fleet manager role) in `/app/acl`.

Viewing the tabs needs no permission. To restrict a tab, bind a permission to its route in `/app/acl`.

---

## 4. Legacy routes

The v2 fleet routes stay in the `userRights` group and are now served by the same `AssetsController` (marked
`@deprecated`):

| Route | Replaced by |
|---|---|
| `hp_companyCars` GET `/assets/fleet` | `getVehicleInfo` (the vehicle list) |
| `hp_showCompanyCar` GET `/assets/fleet/{plates}` | `getVehicleInfo` |
| `hp_addCompanyCars` POST `/assets/fleet` | `create-vehicle` modal |
| `hp_uploadCarAvatarImage` POST `/assets/fleet/carAvatar` | picture upload in the Overview |
| `hp_deactivateCar` PUT `/assets/fleet/deactivate/{id}` | Decommission button |

The menu **Imovina → Vozni park** still links to `hp_companyCars`. To switch to the new module:

1. In the **Menu builder** (`/app/menu-builder`), change the link to `getVehicleInfo` (or add the whole assets
   module with *Add a group with all the routes of the module*), then export the menus.
2. Once nothing links to the old routes, delete them from `routes/web.php`, the `@deprecated` methods of
   `AssetsController`, `resources/views/hidro-projekt/ASSETS/`, `app/Livewire/HidroProjekt/Assets/`,
   `resources/views/components/assets/` and `app/View/Components/assets/`.

---

## 5. Installation

Nothing runs by hand. The deploy runs the migrations first (`artisan:migrate`), then the installers
(`auto-install:check`).

### Migrations

| File | What it does |
|---|---|
| `2026_11_30_000001_create_company_assets_table.php` | the `company_assets` table |
| `2026_11_30_000002_add_asset_id_to_company_cars_table.php` | `company_cars.asset_id` (unique, foreign key, set to NULL when the asset is deleted) |
| `2026_12_01_000001_extend_company_cars_table.php` | the Vehicle info fields on `company_cars` (all nullable) + `custom_fields` |
| `2026_12_01_000002_create_company_vehicle_records_table.php` | `company_vehicle_records`: the entries of the vehicle lists |

### Installers (`installers/auto-installations/`)

| File | Type | What it does |
|---|---|---|
| `2026_11_30_120000_assets_module.json` | `app_modules_sync` | the `assets` module (`AssetsController`) and its two tabs |
| `2026_11_30_120001_assets_acl.json` | `acl_sync` | the three permissions (no roles) |
| `2026_11_30_120002_assets_hr_translations.php` | translations | Croatian texts for the new screens. It only fills empty translations. |
| `2026_11_30_120003_link_vehicles_to_assets.php` | basic | an asset row for every existing vehicle, linked by `asset_id` (safe to run again) |
| `2026_11_30_120004_company_assets_example_data.php` | basic | the 16 example assets, `is_example = 1` (once per environment) |
| `2026_11_30_120005_assign_inventory_numbers.php` | basic | the automatic inventory number for every asset without one (the vehicles linked before) |
| `2026_12_01_120006_vehicle_info_hr_translations.php` | translations | Croatian texts of Vehicle info (fields, lists, overview, configurator). It only fills empty translations. |

The module and ACL files are separate files rather than changes to `app_modules_sync.json` / `app_sync_acl.json`,
because those files are generated from a local database by `app-modules:export` / `acl:export`. The next export
from a database that ran these installers will include the assets module and permissions. The sync import never
deletes anything and matches by ID, so the two files don't conflict.

---

## 6. Files

```text
app/Http/Controllers/AssetsController.php                 moved from HidroProjekt/, v3 module + legacy methods
app/Console/Commands/RemoveExampleAssetsCommand.php       assets:remove-example-data (kill switch)
app/Models/Assets/CompanyAsset.php                        the register table, categories, statuses
app/Models/Assets/Vehicles/CompanyVehicle.php             casts, relations (asset), registration / service status
app/Models/Assets/Vehicles/CompanyVehicleStatus.php       + status indicator color
app/Models/Assets/Vehicles/VehicleMileage.php             casts, vehicle relation

app/Services/Assets/Vehicles/
    VehicleFields.php                    the editable fields: normalization + rules (create and edit)
    CreateVehicleService.php
    UpdateVehicleInfoService.php         one field at a time
    UpdateVehicleAvatarService.php
    ChangeVehicleStatusService.php
    GetVehicleInfoService.php            overview values (registration, mileage, service)
    GetVehicleCurrentMileageService.php  newest entry per vehicle, one query for all
    GetVehicleMileageLogService.php
app/Services/Application/CompanyProfileService.php    the company code (customize/{company}/company.json until there is a companies table)
app/Services/Assets/CompanyAssets/
    GetCompanyAssetsService.php          register: load (with vehicles), filter, summary
    CompanyAssetDto.php                  one asset (vehicle values from company_cars) + book value / inspection status
    LinkVehiclesToAssetsService.php      asset row (with its inventory number) for each vehicle without one
    InventoryNumberService.php           the automatic inventory numbers, by the company's rules
    AssignInventoryNumbersService.php    a number for every asset without one
    ImportExampleAssetsService.php       the example assets, is_example = 1
    RemoveExampleAssetsService.php       the kill switch
database/migrations/2026_11_30_00000{1,2}_*.php   company_assets + company_cars.asset_id
database/examples/company_assets.json   the example assets
customize/hidro-projekt/company.json    company code HP
customize/hidro-projekt/asset_inventory_numbers.json   inventory number rules

app/Livewire/Modules/Assets/             Index, VehicleInfo
app/Livewire/Modules/Assets/Components/  ChangeVehicleStatus, CreateVehicleModal, VehicleMileageLog,
                                         VehicleOverview, VehicleFieldsForm, VehicleRecords, VehicleRecordModal,
                                         VehicleCostsSummary, VehicleFieldsConfigurator
resources/views/livewire/modules/assets/ the views of the above (+ components/partials/vehicle-*)
config/global-modal.php                  + create-vehicle, change-vehicle-status, vehicle-record, vehicle-fields-configurator

app/Services/Config/VehicleFieldsConfigService.php   the field and list catalogs + the company customization (resolve())
app/Services/Assets/Vehicles/
    ManageVehicleFieldService.php        read / validate / save one field (catalog or own)
    ManageVehicleRecordService.php       save / delete a list entry (+ its file, + the last service)
    GetVehicleRecordsService.php         list rows and states, needs attention, upcoming, costs, fuel
    VehicleFieldOptions.php              options: lists, workers, construction sites
app/Models/Assets/Vehicles/CompanyVehicleRecord.php   one list entry
database/migrations/2026_12_01_00000{1,2}_*.php       the Vehicle info fields + company_vehicle_records
customize/hidro-projekt/vehicle_fields.json            the company customization (empty: everything is shown)
customize/_example/vehicle_fields.json                 an example of every option
routes/web.php                           + the v3 /assets group
```

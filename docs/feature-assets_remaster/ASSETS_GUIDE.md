# Assets – Remaster Guide

## Overview

The assets part of the app is rebuilt on the v3 standards used by Employees, Working hours and Payroll: a thin
controller with `module()`, Livewire modules, single-purpose services, ACL permissions and translations.

The module has three tabs:

| Tab | Route name | URL | What it shows |
|---|---|---|---|
| Index (box icon) | `getCompanyAssets` | `/assets/register` | **Company assets register**: every asset category with values and inspections. **Example data** for now. |
| Vozila | `getCompanyVehicles` | `/assets/vehicles` | The vehicles table: registration, current mileage, service status. |
| Info vozila | `getVehicleInfo` | `/assets/vehicle-info?vehicle={id}` | One vehicle: editable fields, picture, overview, mileage log. |

The old fleet screens (`/assets/fleet…`, `hp_companyCars` and friends) still work. See [Legacy routes](#4-legacy-routes).

> **No route can be `/assets` itself.** `public/assets` is a real folder (the CSS and JS of the layouts), and
> `public/.htaccess` only sends a request to Laravel when the path is not an existing file or folder. Apache
> therefore answers `/assets` itself with *403 Forbidden* (folder listing is off). That is why the index is
> `/assets/register`. Don't add a route whose path matches a folder or file in `public/`.

**Contents**

1. [Company assets register (example)](#1-company-assets-register-example)
2. [Vehicles](#2-vehicles)
3. [Permissions](#3-permissions)
4. [Legacy routes](#4-legacy-routes)
5. [Installation](#5-installation)
6. [Files](#6-files)

---

## 1. Company assets register (example)

The register is not in the database yet. `GetCompanyAssetsService` reads
**`database/examples/company_assets.json`**: 20 example assets of a water and sewage construction company in
5 categories. The page shows a banner saying the data is example data.

| Category | Key | Examples |
|---|---|---|
| Vehicles | `vehicle` | van, tipper, car, machine trailer |
| Construction machinery | `machinery` | mini excavator, crawler excavator, backhoe loader, plate compactor |
| Tools & equipment | `equipment` | pipe laser, PE welding machine, pressure test unit, generator, pump |
| Site equipment | `site` | site containers |
| IT equipment | `it` | laptop, BDE tablet, printer |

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

### Moving the register to the database

Only `GetCompanyAssetsService::loadAssets()` knows where the data comes from. To use real data:

1. Create a `company_assets` table with the fields of the example file (`inventory_number`, `name`, `category`,
   `brand`, `model`, `serial_number`, `location`, `assigned_to`, `purchase_date`, `purchase_price`,
   `useful_life_years`, `status`, `inspection_type`, `next_inspection`, `note`).
2. Change `loadAssets()` to read the table and map each row with `CompanyAssetDto::fromArray()`.
3. Remove the example banner from `livewire/modules/assets/index.blade.php`.

The filters, summary and module don't change.

---

## 2. Vehicles

Vehicles stay in the `company_cars` table, so the BDE, the workday diary and the mileage keep working as before.
The new code uses `App\Models\Assets\Vehicles\CompanyVehicle`. The old `CompanyCarsModel` reads the same table.

### Vehicles tab

A table of the vehicles **in use**. The *Status* filter shows the decommissioned vehicles or all of them. A row opens
the vehicle in *Info vozila*.

| Column | Source |
|---|---|
| Registration valid until | `valid_to`, with a badge when due soon (30 days) or expired |
| Mileage (km) | the **newest** mileage entry. Not the highest: old entries have typos such as 2,650,850 km. This is the same rule as the BDE. |
| Service | km to the next service (`last_service_at + service_every − current mileage`), badge when within 1,000 km or overdue. `—` when the interval isn't set. |

### Vehicle info tab

Built like *Employees → Info radnika*: a vehicle list on the left (search, *Show decommissioned* switch) and the
selected vehicle on the right.

- **Basic info**: plates, brand, model, registration, date of production, purchase price, last service (km) and
  service interval (km). Each field is saved on its own when it loses focus, as in the worker basic info.
  Plates are stored in uppercase, prices may be written as `12.500,50` and km as `30.000`. Plates already used by
  another vehicle in use are refused: `VŽ-123-AB`, `VŽ 123 AB` and `vž123ab` count as the same plates.
- **Overview**: status, registration (with days left), current mileage and next service.
- **Decommission / Back in use** button.
- **Picture**: upload (jpg, png or webp, up to 5 MB) into `public/images/assets/cars`, the folder the old screen
  uses. The web server needs write access to that folder (see `ToDo`).
- **Mileage log**: the start and end km from the work day reports, with the date and construction site, newest first, 50
  at a time. It also shows the km driven this year. Suspicious entries (end lower than start, a value missing, or more than 1,500 km in a day)
  are shown in red and left out of the total.

**New vehicle**: the green button on both tabs opens the global modal `create-vehicle` (`CreateVehicleModal`).
Plates, brand, model and registration are required, as in the old form.

**Decommission**: sets `active = -1`. The vehicle can no longer be picked in the workday diary or the BDE, and its
mileage log is kept. *Back in use* is refused when another vehicle in use has the same plates.

---

## 3. Permissions

| Key | Name | Guards |
|---|---|---|
| `assets.vehicles.create` | Create new vehicle | the *New vehicle* buttons and `CreateVehicleModal::create()` |
| `assets.vehicles.edit` | Edit vehicle info | the basic info fields and the picture |
| `assets.vehicles.status` | Decommission / reactivate vehicle | the status buttons and `ChangeVehicleStatus::changeStatus()` |

Every permission is checked again in the Livewire action, not only on the button. Super admins have all of them.
**No role is shipped**: give the permissions to a role (e.g. a fleet manager role) in `/app/acl`.

Viewing the tabs needs no permission. To restrict a tab, bind a permission to its route in `/app/acl`.

---

## 4. Legacy routes

The v2 fleet routes stay in the `userRights` group and are now served by the same `AssetsController` (marked
`@deprecated`):

| Route | Replaced by |
|---|---|
| `hp_companyCars` GET `/assets/fleet` | `getCompanyVehicles` |
| `hp_showCompanyCar` GET `/assets/fleet/{plates}` | `getVehicleInfo` |
| `hp_addCompanyCars` POST `/assets/fleet` | `create-vehicle` modal |
| `hp_uploadCarAvatarImage` POST `/assets/fleet/carAvatar` | picture upload in Basic info |
| `hp_deactivateCar` PUT `/assets/fleet/deactivate/{id}` | Decommission button |

The menu **Imovina → Vozni park** still links to `hp_companyCars`. To switch to the new module:

1. In the **Menu builder** (`/app/menu-builder`), change the link to `getCompanyVehicles` (or add the whole assets
   module with *Add a group with all the routes of the module*), then export the menus.
2. Once nothing links to the old routes, delete them from `routes/web.php`, the `@deprecated` methods of
   `AssetsController`, `resources/views/hidro-projekt/ASSETS/`, `app/Livewire/HidroProjekt/Assets/`,
   `resources/views/components/assets/` and `app/View/Components/assets/`.

---

## 5. Installation

Nothing runs by hand: the deploy (`auto-install:check`) installs the three new files in
`installers/auto-installations/`:

| File | Type | What it does |
|---|---|---|
| `2026_11_30_120000_assets_module.json` | `app_modules_sync` | the `assets` module (`AssetsController`) and its three tabs |
| `2026_11_30_120001_assets_acl.json` | `acl_sync` | the three permissions (no roles) |
| `2026_11_30_120002_assets_hr_translations.php` | translations | Croatian texts for the new screens. It only fills empty translations. |

They are separate files rather than changes to `app_modules_sync.json` / `app_sync_acl.json`, because those files
are generated from a local database by `app-modules:export` / `acl:export`. The next export from a database that ran
these installers will include the assets module and permissions. The sync import never deletes anything and matches
by ID, so the two files don't conflict.

No migration: the `company_cars` table is unchanged.

---

## 6. Files

```
app/Http/Controllers/AssetsController.php                 moved from HidroProjekt/, v3 module + legacy methods
app/Models/Assets/Vehicles/CompanyVehicle.php             casts, relations, registration / service status
app/Models/Assets/Vehicles/CompanyVehicleStatus.php       + status indicator color
app/Models/Assets/Vehicles/VehicleMileage.php             casts, vehicle relation

app/Services/Assets/Vehicles/
    VehicleFields.php                    the editable fields: normalization + rules (create and edit)
    CreateVehicleService.php
    UpdateVehicleInfoService.php         one field at a time
    UpdateVehicleAvatarService.php
    ChangeVehicleStatusService.php
    GetVehicleInfoService.php            form values + overview
    GetVehicleCurrentMileageService.php  newest entry per vehicle, one query for all
    GetVehicleMileageLogService.php
app/Services/Assets/CompanyAssets/
    GetCompanyAssetsService.php          register: load, filter, summary (EXAMPLE data source)
    CompanyAssetDto.php                  one asset + book value / inspection status
database/examples/company_assets.json   the example assets

app/Livewire/Modules/Assets/             Index, Vehicles, VehicleInfo
app/Livewire/Modules/Assets/Components/  VehiclesTable, VehicleTableActions, ChangeVehicleStatus,
                                         CreateVehicleModal, VehicleBasicInfo, VehicleMileageLog
resources/views/livewire/modules/assets/ the views of the above
config/global-modal.php                  + create-vehicle
routes/web.php                           + the v3 /assets group
```

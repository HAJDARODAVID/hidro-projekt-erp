# Customize folder

Per company customizations: which fields a screen shows (their labels, options and order), the company profile and
the company's rules, such as the inventory numbers. The database always has every field. A customization only decides
what the screen uses.

```
customize/
  _example/                 examples of every option (not a company)
  hidro-projekt/            one folder per company (folder name = company)
    workplace_fields.json   Employees → Workplaces (contracts)
    vehicle_fields.json     Assets → Vehicle info (tabs, fields, lists)
    company.json            company profile: the company code (HP)
    asset_inventory_numbers.json   Assets → automatic inventory numbers
```

## Which company is active

`APP_COMPANY` in `.env` (default `hidro-projekt`), see `config/customize.php`.
Later this comes from the company table. `CustomizeService::currentCompany()` is the only
place that has to change for that.

## Rules

- **No file = no customization:** the screen shows everything.
- A file with only a `"$comment"` (like `hidro-projekt/workplace_fields.json`) also shows everything.
  `"$comment"` is ignored everywhere, so use it for notes.
- **Invalid JSON is not ignored.** The screen shows everything and a warning with the error until the
  file is fixed.
- Folder and file names: letters, numbers, `-` and `_` only.
- Nothing here is secret: the files are committed and deployed with the code.

## workplace_fields.json

The full field list (with numbers, tabs and types) is in
`App\Services\Config\WorkplaceFieldsConfigService::CATALOG`. Every part is optional.

| Key | What it does |
|---|---|
| `only` | Show **only** these fields. The core fields `key`, `name`, `active` are always shown. |
| `tabs` | `"tab": false` hides a tab, `"tab": { "label": "…" }` renames it. Tabs: `basic`, `contract`, `requirements`, `pay`, `workers`. `basic` can't be hidden. A tab without fields disappears. |
| `fields` | `"field": false` hides a field. `"field": { … }` changes `label`, `help` (tooltip), `options` (select / checks), `required`, `tab` (move it). |
| `order` | `"tab": ["field", …]` order inside a tab. Fields not listed follow in the default order. |
| `custom` | The company's own fields: `{ "tab", "label", "type", "options", "help", "required" }`. Types: `text`, `textarea`, `number`, `date`, `select`, `switch`, `checks`, `range`. Stored in `workplaces.custom_fields` (JSON). |

Unknown fields, tabs or types are ignored and listed as warnings on the screen
(*Field configuration → Show JSON*).

Full example: [`_example/workplace_fields.json`](_example/workplace_fields.json).

## vehicle_fields.json

Assets → Vehicle info: the tabs, the fields and the lists of a vehicle. The catalogs are
`App\Services\Config\VehicleFieldsConfigService::CATALOG` (fields) and `::RECORDS` (lists). A super admin can also
edit this file with the configurator (gear button in Vehicle info), which has a preview. Every part is optional.

| Key | What it does |
|---|---|
| `only` | Show **only** these fields. The core fields `plates`, `brand`, `model`, `validTo` are always shown. |
| `tabs` | `"tab": false` hides a tab, `"tab": { "label": "…" }` renames it. Tabs: `overview`, `basic`, `assignment`, `deadlines`, `service`, `mileage`, `costs`, `damage`. `overview` and `basic` can't be hidden. A tab without fields and lists disappears. |
| `fields` | `"field": false` hides a field. `"field": { … }` changes `label`, `help`, `options` (only fields with a list; driver / site list the workers / sites), `required`, `tab` (move it; not to `overview` / `mileage`). |
| `order` | `"tab": ["field", …]` order inside a tab. Fields not listed follow in the default order. |
| `custom` | The company's own fields: `{ "tab", "group", "label", "type", "options", "help", "required" }`. Types: `text`, `textarea`, `number`, `date`, `select`, `switch`, `checks`. `group` = the heading it is shown under (default *Own fields*). Stored in `company_cars.custom_fields` (JSON). |
| `records` | The lists: `"list": false` hides it, `"list": { "label": "…", "fields": { "field": false \| { "label", "help", "options" } } }` renames it / changes its fields. Lists: `assignment`, `equipment`, `deadline`, `document`, `service`, `defect`, `tyre`, `fuel`, `damage`, `fine`. The required fields of a list can't be hidden. |

Hidden fields, options and lists keep their saved values; they show again when switched back on. Unknown fields,
tabs, lists or types are ignored and listed as warnings to the super admin (Vehicle info and the configurator).

Full example: [`_example/vehicle_fields.json`](_example/vehicle_fields.json).

## company.json

The company profile, until there is a companies table. Read it with `CompanyProfileService`, which is the only
class that has to change when the table comes.

| Key | What it does |
|---|---|
| `code` | Short company code: letters and digits, up to 10, stored in upper case. It is the `{prefix}` of the inventory numbers. Without it: the initials of the folder name (`hidro-projekt` → `HP`). |

## asset_inventory_numbers.json

The rules of the automatic inventory numbers of the company assets (`InventoryNumberService`): one pattern per
category. A category the file leaves out uses its default from `InventoryNumberService::DEFAULT_RULES`. Those
defaults are the same as the Hidro-projekt rules.

```json
{
    "vehicle":   "{prefix}-{plates}",
    "machinery": "{prefix}-STR-{seq:4}",
    "equipment": "{prefix}-OPR-{seq:4}",
    "site":      "{prefix}-GRD-{seq:4}",
    "it":        "{prefix}-IT-{seq:4}"
}
```

| Token | Value |
|---|---|
| `{prefix}` | the company code (`company.json`), e.g. `HP` |
| `{plates}` | **vehicles only**: the plates, upper case letters and digits without diacritics, `VŽ-482-TH` → `VZ482TH` |
| `{seq}`, `{seq:N}` | the next running number of the pattern, with N digits (1–10), e.g. `{seq:4}` → `0006` |

- A pattern needs `{seq}` or `{plates}`, and can have `{seq}` only once. Besides the tokens, it can contain only
  letters, digits and `-` `/` `.` `_`.
- A number that is taken gets `-2`, `-3` and so on (e.g. two vehicles with the same plates).
- A number is given once, when the asset is created. Changing a rule doesn't renumber the existing assets.
- An invalid pattern or an unknown category is ignored and written to the log (`storage/logs`), and the category
  uses its default pattern.
- Invalid JSON in this file or in `company.json` is not ignored: the *New vehicle* modal refuses to create a vehicle,
  with an error that names the file, until the file is fixed.

Example with other patterns: [`_example/asset_inventory_numbers.json`](_example/asset_inventory_numbers.json).

## Adding a new customizable screen

1. Put the screen's full field list in a service, like `WorkplaceFieldsConfigService::CATALOG`.
2. Read the company's file with `CustomizeService::get('<name>')` (returns `NULL` when there is none).
3. Document the file here.

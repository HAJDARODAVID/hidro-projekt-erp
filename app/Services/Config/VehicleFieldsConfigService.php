<?php

namespace App\Services\Config;

use App\Services\Application\CustomizeService;

class VehicleFieldsConfigService
{
    /**Tabs in their default order */
    public const TABS = [
        'overview'   => 'Overview',
        'basic'      => 'Basic info',
        'assignment' => 'Assignment & equipment',
        'deadlines'  => 'Deadlines & documents',
        'service'    => 'Service & tyres',
        'mileage'    => 'Mileage log',
        'costs'      => 'Fuel & costs',
        'damage'     => 'Damage & fines',
    ];

    /**Tabs that can't be hidden */
    public const CORE_TABS = ['overview', 'basic'];

    /**Tabs that show no fields (calculated, or a list of their own) */
    public const NO_FIELD_TABS = ['overview', 'mileage'];

    /**Fields that every company has (the "new vehicle" modal needs them) */
    public const CORE_FIELDS = ['plates', 'brand', 'model', 'validTo'];

    public const FIELD_TYPES = ['text', 'textarea', 'number', 'date', 'select', 'switch', 'checks'];

    /**Options read from the database instead of a list: the workers, the construction sites */
    public const DYNAMIC_OPTIONS = ['workers', 'sites'];

    /**Group of the company's own fields when it gives none */
    public const CUSTOM_GROUP = 'Own fields';

    /**
     * The field catalog: field => [no, tab, group, type, label, options, help]
     * options: a list for select / checks, or one of DYNAMIC_OPTIONS
     */
    public const CATALOG = [
        // Basic info: identification
        'plates'            => [1,  'basic',      'Identification',          'text',     'Plates',                        NULL, 'Stored in uppercase. Plates of another vehicle in use are refused.'],
        'vin'               => [2,  'basic',      'Identification',          'text',     'VIN (chassis number)',          NULL, '17 characters'],
        'brand'             => [3,  'basic',      'Identification',          'text',     'Brand',                         NULL, NULL],
        'model'             => [4,  'basic',      'Identification',          'text',     'Model',                         NULL, NULL],
        'variant'           => [5,  'basic',      'Identification',          'text',     'Variant',                       NULL, 'Engine / version, e.g. 2.2 BlueHDi 140 L3H2'],
        'category'          => [6,  'basic',      'Identification',          'select',   'Category',                      ['M1 – passenger car', 'N1 – light commercial (up to 3,5 t)', 'N2 – truck (3,5 – 12 t)', 'N3 – truck (over 12 t)', 'O – trailer', 'Work machine', 'Other'], NULL],
        'bodyType'          => [7,  'basic',      'Identification',          'select',   'Body type',                     ['Passenger car', 'Estate', 'SUV', 'Panel van', 'Crew van', 'Pickup', 'Tipper', 'Truck', 'Truck with crane', 'Trailer'], NULL],
        'colour'            => [8,  'basic',      'Identification',          'text',     'Colour',                        NULL, NULL],
        'dop'               => [9,  'basic',      'Identification',          'date',     'Date of production',            NULL, NULL],
        'firstRegistration' => [10, 'basic',      'Identification',          'date',     'First registration',            NULL, NULL],
        'validTo'           => [11, 'basic',      'Identification',          'date',     'Registration valid until',      NULL, 'Registration and technical inspection'],
        'registrationDocNo' => [12, 'basic',      'Identification',          'text',     'Registration certificate nr',   NULL, 'Prometna dozvola'],
        'owner'             => [13, 'basic',      'Identification',          'text',     'Owner',                         NULL, 'As in the registration certificate, e.g. the leasing company'],
        'registeredUser'    => [14, 'basic',      'Identification',          'text',     'Registered user',               NULL, NULL],
        'gpsTracker'        => [15, 'basic',      'Identification',          'text',     'GPS tracker',                   NULL, 'Device ID'],
        // Basic info: technical data
        'fuelType'          => [16, 'basic',      'Technical data',          'select',   'Fuel',                          ['Diesel', 'Petrol', 'LPG', 'CNG', 'Electric', 'Hybrid', 'Plug-in hybrid'], NULL],
        'engineCc'          => [17, 'basic',      'Technical data',          'number',   'Engine [cm³]',                  NULL, NULL],
        'powerKw'           => [18, 'basic',      'Technical data',          'number',   'Power [kW]',                    NULL, NULL],
        'emissionClass'     => [19, 'basic',      'Technical data',          'select',   'Emission class',                ['Euro 3', 'Euro 4', 'Euro 5', 'Euro 6', 'Euro 6d', 'Euro 7', 'Zero emission'], NULL],
        'co2'               => [20, 'basic',      'Technical data',          'number',   'CO₂ [g/km]',                    NULL, NULL],
        'gearbox'           => [21, 'basic',      'Technical data',          'select',   'Gearbox',                       ['Manual', 'Automatic'], NULL],
        'drive'             => [22, 'basic',      'Technical data',          'select',   'Drive',                         ['Front-wheel', 'Rear-wheel', '4x4'], NULL],
        'grossWeight'       => [23, 'basic',      'Technical data',          'number',   'Gross weight [kg]',             NULL, NULL],
        'kerbWeight'        => [24, 'basic',      'Technical data',          'number',   'Kerb weight [kg]',              NULL, NULL],
        'payload'           => [25, 'basic',      'Technical data',          'number',   'Payload [kg]',                  NULL, NULL],
        'towingBraked'      => [26, 'basic',      'Technical data',          'number',   'Towing, braked [kg]',           NULL, NULL],
        'towingUnbraked'    => [27, 'basic',      'Technical data',          'number',   'Towing, unbraked [kg]',         NULL, 'A trailer over 750 kg needs a BE licence'],
        'seats'             => [28, 'basic',      'Technical data',          'number',   'Seats',                         NULL, NULL],
        'dimensions'        => [29, 'basic',      'Technical data',          'text',     'Length × width × height [mm]',  NULL, NULL],
        'cargoVolume'       => [30, 'basic',      'Technical data',          'number',   'Cargo volume [m³]',             NULL, NULL],
        'fuelTank'          => [31, 'basic',      'Technical data',          'number',   'Fuel tank [L]',                 NULL, NULL],
        'tyreSize'          => [32, 'basic',      'Technical data',          'text',     'Tyre size',                     NULL, 'e.g. 225/75 R16C'],
        'extras'            => [33, 'basic',      'Technical data',          'checks',   'Equipment',                     ['Towbar', 'Roof rack', 'Crane', 'Tipper', 'Tachograph', 'Air conditioning', 'Parking sensors', 'Rear camera'], NULL],
        'notes'             => [34, 'basic',      'Notes',                   'textarea', 'Notes',                         NULL, NULL],
        // Assignment
        'driver'            => [35, 'assignment', 'Current assignment',      'select',   'Driver',                        'workers', 'The worker who drives the vehicle now'],
        'responsible'       => [36, 'assignment', 'Current assignment',      'select',   'Responsible person',            'workers', 'E.g. the fleet manager'],
        'site'              => [37, 'assignment', 'Current assignment',      'select',   'Construction site',             'sites', NULL],
        'costCentre'        => [38, 'assignment', 'Current assignment',      'text',     'Cost centre',                   NULL, NULL],
        'homeBase'          => [39, 'assignment', 'Current assignment',      'text',     'Home base',                     NULL, 'Where the vehicle is parked, e.g. Varaždin yard, spot 7'],
        'allowedDrivers'    => [40, 'assignment', 'Current assignment',      'text',     'Also allowed to drive',         NULL, NULL],
        'licence'           => [41, 'assignment', 'Current assignment',      'select',   'Licence needed',                ['B', 'BE', 'C1', 'C1E', 'C', 'CE', 'D'], NULL],
        'keysInfo'          => [42, 'assignment', 'Keys, cards and devices', 'textarea', 'Keys',                          NULL, 'Where is each key'],
        'fuelCard'          => [43, 'assignment', 'Keys, cards and devices', 'text',     'Fuel card',                     NULL, 'Provider and the last digits'],
        'tollDevice'        => [44, 'assignment', 'Keys, cards and devices', 'text',     'Toll device (ENC)',             NULL, NULL],
        // Service plan
        'lastServiceAt'     => [45, 'service',    'Service plan',            'number',   'Last service at (km)',          NULL, NULL],
        'lastServiceDate'   => [46, 'service',    'Service plan',            'date',     'Last service date',             NULL, NULL],
        'serviceEvery'      => [47, 'service',    'Service plan',            'number',   'Service every (km)',            NULL, NULL],
        'serviceEveryMonths' => [48, 'service',   'Service plan',            'number',   'Service every (months)',        NULL, 'Whichever comes first: the km or the months'],
        'consumptionNorm'   => [49, 'service',    'Service plan',            'number',   'Consumption norm [L/100 km]',   NULL, 'The fuel log compares the consumption with it'],
        // Purchase, financing and depreciation
        'purchaseDate'      => [50, 'costs',      'Purchase and financing',  'date',     'Purchase date',                 NULL, 'The depreciation starts on this day'],
        'purchasePrice'     => [51, 'costs',      'Purchase and financing',  'number',   'Purchase price [€]',            NULL, 'Without VAT'],
        'supplier'          => [52, 'costs',      'Purchase and financing',  'text',     'Supplier',                      NULL, NULL],
        'invoiceNo'         => [53, 'costs',      'Purchase and financing',  'text',     'Purchase invoice',              NULL, NULL],
        'financing'         => [54, 'costs',      'Purchase and financing',  'select',   'Financing',                     ['Cash', 'Financial leasing', 'Operating leasing', 'Loan', 'Rent'], NULL],
        'lessor'            => [55, 'costs',      'Purchase and financing',  'text',     'Leasing company / bank',        NULL, NULL],
        'contractNo'        => [56, 'costs',      'Purchase and financing',  'text',     'Contract nr',                   NULL, NULL],
        'instalment'        => [57, 'costs',      'Purchase and financing',  'number',   'Monthly instalment [€]',        NULL, NULL],
        'financingEnds'     => [58, 'costs',      'Purchase and financing',  'date',     'Financing ends',                NULL, NULL],
        'usefulLife'        => [59, 'costs',      'Depreciation',            'number',   'Useful life [years]',           NULL, 'Straight-line depreciation; the register shows the book value'],
        'plannedReplacement' => [60, 'costs',     'Depreciation',            'text',     'Planned replacement',           NULL, 'e.g. 2029 or at 250.000 km'],
    ];

    /**
     * Where each catalog field is saved: field => [table, column]
     * table: "cars" = company_cars, "asset" = the vehicle's company_assets row.
     * The company's own fields are saved in company_cars.custom_fields (JSON).
     */
    public const COLUMNS = [
        'plates'             => ['cars', 'car_plates'],
        'vin'                => ['cars', 'vin'],
        'brand'              => ['cars', 'brand'],
        'model'              => ['cars', 'model'],
        'variant'            => ['cars', 'variant'],
        'category'           => ['cars', 'category'],
        'bodyType'           => ['cars', 'body_type'],
        'colour'             => ['cars', 'colour'],
        'dop'                => ['cars', 'dop'],
        'firstRegistration'  => ['cars', 'first_registration'],
        'validTo'            => ['cars', 'valid_to'],
        'registrationDocNo'  => ['cars', 'registration_doc_no'],
        'owner'              => ['cars', 'owner'],
        'registeredUser'     => ['cars', 'registered_user'],
        'gpsTracker'         => ['cars', 'gps_tracker'],
        'fuelType'           => ['cars', 'fuel_type'],
        'engineCc'           => ['cars', 'engine_cc'],
        'powerKw'            => ['cars', 'power_kw'],
        'emissionClass'      => ['cars', 'emission_class'],
        'co2'                => ['cars', 'co2'],
        'gearbox'            => ['cars', 'gearbox'],
        'drive'              => ['cars', 'drive'],
        'grossWeight'        => ['cars', 'gross_weight'],
        'kerbWeight'         => ['cars', 'kerb_weight'],
        'payload'            => ['cars', 'payload'],
        'towingBraked'       => ['cars', 'towing_braked'],
        'towingUnbraked'     => ['cars', 'towing_unbraked'],
        'seats'              => ['cars', 'seats'],
        'dimensions'         => ['cars', 'dimensions'],
        'cargoVolume'        => ['cars', 'cargo_volume'],
        'fuelTank'           => ['cars', 'fuel_tank'],
        'tyreSize'           => ['cars', 'tyre_size'],
        'extras'             => ['cars', 'extras'],
        'notes'              => ['asset', 'note'],
        'driver'             => ['asset', 'worker_id'],
        'responsible'        => ['cars', 'responsible_id'],
        'site'               => ['asset', 'construction_site_id'],
        'costCentre'         => ['cars', 'cost_centre'],
        'homeBase'           => ['asset', 'location'],
        'allowedDrivers'     => ['cars', 'allowed_drivers'],
        'licence'            => ['cars', 'licence'],
        'keysInfo'           => ['cars', 'keys_info'],
        'fuelCard'           => ['cars', 'fuel_card'],
        'tollDevice'         => ['cars', 'toll_device'],
        'lastServiceAt'      => ['cars', 'last_service_at'],
        'lastServiceDate'    => ['cars', 'last_service_date'],
        'serviceEvery'       => ['cars', 'service_every'],
        'serviceEveryMonths' => ['cars', 'service_every_months'],
        'consumptionNorm'    => ['cars', 'consumption_norm'],
        'purchaseDate'       => ['asset', 'purchase_date'],
        'purchasePrice'      => ['cars', 'purchase_price'],
        'supplier'           => ['cars', 'supplier'],
        'invoiceNo'          => ['cars', 'invoice_no'],
        'financing'          => ['cars', 'financing'],
        'lessor'             => ['cars', 'lessor'],
        'contractNo'         => ['cars', 'contract_no'],
        'instalment'         => ['cars', 'instalment'],
        'financingEnds'      => ['cars', 'financing_ends'],
        'usefulLife'         => ['asset', 'useful_life_years'],
        'plannedReplacement' => ['cars', 'planned_replacement'],
    ];

    /**Catalog fields saved by VehicleFields (the same rules as the "new vehicle" modal): field => VehicleFields field */
    public const LEGACY_FIELDS = [
        'plates'        => 'plates',
        'brand'         => 'brand',
        'model'         => 'model',
        'validTo'       => 'valid_to',
        'dop'           => 'dop',
        'purchasePrice' => 'purchase_price',
        'lastServiceAt' => 'last_service_at',
        'serviceEvery'  => 'service_every',
    ];

    /**Limits of number fields: field => [min, max, integer] (they also fit the column). Others: 0 .. 99999999, decimals. */
    public const NUMBER_LIMITS = [
        'engineCc'           => [0, 30000, TRUE],
        'powerKw'            => [0, 2000, TRUE],
        'co2'                => [0, 2000, TRUE],
        'grossWeight'        => [0, 100000, TRUE],
        'kerbWeight'         => [0, 100000, TRUE],
        'payload'            => [0, 100000, TRUE],
        'towingBraked'       => [0, 100000, TRUE],
        'towingUnbraked'     => [0, 100000, TRUE],
        'seats'              => [0, 100, TRUE],
        'cargoVolume'        => [0, 999, FALSE],
        'fuelTank'           => [0, 9999, TRUE],
        'serviceEveryMonths' => [1, 120, TRUE],
        'consumptionNorm'    => [0, 200, FALSE],
        'instalment'         => [0, 9999999, FALSE],
        'usefulLife'         => [1, 50, TRUE],
    ];

    /**Max. length of a text field: field => length. Others: TEXT_MAX_LENGTH, textarea: TEXTAREA_MAX_LENGTH */
    public const TEXT_LIMITS = ['vin' => 17, 'gpsTracker' => 100, 'registrationDocNo' => 50];

    public const TEXT_MAX_LENGTH = 255;

    public const TEXTAREA_MAX_LENGTH = 5000;

    /**Max. length of one option (select / checks) */
    public const OPTION_MAX_LENGTH = 100;

    /**Max. number of options of one field */
    public const OPTIONS_MAX = 100;

    /**
     * The lists of a vehicle: type => ['tab', 'label', 'fields' => [field => definition]]
     * A field definition: type, label, options (list / DYNAMIC_OPTIONS), required, column, list, help
     *   column: date | due_at | km | amount | state = saved in that column of company_vehicle_records
     *           (sorted, summed, shown in the overview); without a column the value is saved in data (JSON)
     *   list:   shown as a column of the list (the rest only in the edit modal)
     * Types: FIELD_TYPES + "file" (one uploaded file, see CompanyVehicleRecord::DOCUMENT_FOLDER).
     */
    public const RECORDS = [
        'assignment' => ['tab' => 'assignment', 'label' => 'Drivers so far', 'fields' => [
            'date'     => ['type' => 'date',     'label' => 'From',                  'required' => TRUE, 'column' => 'date', 'list' => TRUE],
            'until'    => ['type' => 'date',     'label' => 'To',                    'list' => TRUE],
            'driver'   => ['type' => 'select',   'label' => 'Driver',                'options' => 'workers', 'required' => TRUE, 'list' => TRUE],
            'site'     => ['type' => 'select',   'label' => 'Main construction site', 'options' => 'sites', 'list' => TRUE],
            'km'       => ['type' => 'number',   'label' => 'km at handover',        'column' => 'km', 'list' => TRUE],
            'protocol' => ['type' => 'text',     'label' => 'Handover protocol',     'list' => TRUE, 'help' => 'Signed? Where is it kept?'],
            'note'     => ['type' => 'textarea', 'label' => 'Note'],
        ]],
        'equipment' => ['tab' => 'assignment', 'label' => 'Equipment in the vehicle', 'fields' => [
            'item'     => ['type' => 'select',   'label' => 'Item',                  'options' => ['Warning triangle', 'Reflective vests', 'First aid kit', 'Fire extinguisher', 'Spare wheel and jack', 'Tow rope', 'Jumper cables', 'Snow chains', 'Cargo straps'], 'required' => TRUE, 'list' => TRUE],
            'qty'      => ['type' => 'number',   'label' => 'Qty',                   'list' => TRUE],
            'state'    => ['type' => 'select',   'label' => 'State',                 'options' => ['OK', 'Missing', 'Damaged'], 'required' => TRUE, 'column' => 'state', 'list' => TRUE],
            'dueAt'    => ['type' => 'date',     'label' => 'Expires / next check',  'column' => 'due_at', 'list' => TRUE],
            'date'     => ['type' => 'date',     'label' => 'Checked on',            'column' => 'date', 'list' => TRUE],
            'note'     => ['type' => 'text',     'label' => 'Note',                  'list' => TRUE],
        ]],
        'deadline' => ['tab' => 'deadlines', 'label' => 'Deadlines', 'fields' => [
            'kind'      => ['type' => 'select',   'label' => 'What',                 'options' => ['Compulsory insurance (AO)', 'Comprehensive insurance (kasko)', 'Fire extinguisher service', 'First aid kit', 'Tachograph calibration', 'Vignette', 'Manufacturer warranty', 'Other'], 'required' => TRUE, 'list' => TRUE],
            'reference' => ['type' => 'text',     'label' => 'Provider / policy nr',  'list' => TRUE],
            'date'      => ['type' => 'date',     'label' => 'Done / valid from',     'column' => 'date', 'list' => TRUE],
            'dueAt'     => ['type' => 'date',     'label' => 'Valid until',           'required' => TRUE, 'column' => 'due_at', 'list' => TRUE],
            'amount'    => ['type' => 'number',   'label' => 'Cost [€]',              'column' => 'amount', 'list' => TRUE],
            'note'      => ['type' => 'textarea', 'label' => 'Note'],
        ]],
        'document' => ['tab' => 'deadlines', 'label' => 'Documents', 'fields' => [
            'name'      => ['type' => 'text',     'label' => 'Document',              'required' => TRUE, 'list' => TRUE],
            'docType'   => ['type' => 'select',   'label' => 'Type',                  'options' => ['Registration', 'Inspection', 'Insurance', 'Purchase', 'Financing', 'Homologation', 'Handover protocol', 'Other'], 'list' => TRUE],
            'dueAt'     => ['type' => 'date',     'label' => 'Valid until',           'column' => 'due_at', 'list' => TRUE],
            'file'      => ['type' => 'file',     'label' => 'File',                  'required' => TRUE, 'list' => TRUE, 'help' => 'PDF or a picture, up to 10 MB'],
        ]],
        'service' => ['tab' => 'service', 'label' => 'Service history', 'fields' => [
            'date'           => ['type' => 'date',     'label' => 'Date',             'required' => TRUE, 'column' => 'date', 'list' => TRUE],
            'km'             => ['type' => 'number',   'label' => 'km',               'column' => 'km', 'list' => TRUE],
            'serviceType'    => ['type' => 'select',   'label' => 'Type',             'options' => ['Regular service', 'Repair', 'Tyres', 'Inspection', 'Other'], 'required' => TRUE, 'list' => TRUE],
            'work'           => ['type' => 'textarea', 'label' => 'Work done',        'required' => TRUE, 'list' => TRUE],
            'workshop'       => ['type' => 'text',     'label' => 'Workshop',         'list' => TRUE],
            'invoice'        => ['type' => 'text',     'label' => 'Invoice',          'list' => TRUE],
            'amount'         => ['type' => 'number',   'label' => 'Cost [€]',         'column' => 'amount', 'list' => TRUE],
            'resetsInterval' => ['type' => 'switch',   'label' => 'Resets the service interval', 'help' => 'Saves the km and the date as the last service of the vehicle'],
        ]],
        'defect' => ['tab' => 'service', 'label' => 'Reported defects', 'fields' => [
            'date'        => ['type' => 'date',     'label' => 'Reported',            'required' => TRUE, 'column' => 'date', 'list' => TRUE],
            'reportedBy'  => ['type' => 'select',   'label' => 'By',                  'options' => 'workers', 'list' => TRUE],
            'description' => ['type' => 'textarea', 'label' => 'Defect',              'required' => TRUE, 'list' => TRUE],
            'state'       => ['type' => 'select',   'label' => 'State',               'options' => ['Open', 'In progress', 'Fixed'], 'required' => TRUE, 'column' => 'state', 'list' => TRUE],
            'nextStep'    => ['type' => 'text',     'label' => 'Next step',           'list' => TRUE],
        ]],
        'tyre' => ['tab' => 'service', 'label' => 'Tyres', 'fields' => [
            'set'   => ['type' => 'select',   'label' => 'Set',                       'options' => ['Summer', 'Winter', 'All-season', 'Spare wheel'], 'required' => TRUE, 'list' => TRUE],
            'make'  => ['type' => 'text',     'label' => 'Tyres',                     'list' => TRUE],
            'size'  => ['type' => 'text',     'label' => 'Size',                      'list' => TRUE],
            'dot'   => ['type' => 'text',     'label' => 'DOT',                       'list' => TRUE, 'help' => 'Week / year of production, e.g. 38/2024'],
            'tread' => ['type' => 'number',   'label' => 'Tread [mm]',                'list' => TRUE],
            'where' => ['type' => 'text',     'label' => 'Where',                     'list' => TRUE],
            'state' => ['type' => 'select',   'label' => 'State',                     'options' => ['On the vehicle', 'Stored', 'Replace soon', 'Worn out'], 'required' => TRUE, 'column' => 'state', 'list' => TRUE],
            'date'  => ['type' => 'date',     'label' => 'Mounted / stored on',       'column' => 'date'],
        ]],
        'fuel' => ['tab' => 'costs', 'label' => 'Fuel log', 'fields' => [
            'date'    => ['type' => 'date',   'label' => 'Date',                      'required' => TRUE, 'column' => 'date', 'list' => TRUE],
            'km'      => ['type' => 'number', 'label' => 'km',                        'column' => 'km', 'list' => TRUE, 'help' => 'Needed for the consumption'],
            'station' => ['type' => 'text',   'label' => 'Station',                   'list' => TRUE],
            'driver'  => ['type' => 'select', 'label' => 'Driver',                    'options' => 'workers', 'list' => TRUE],
            'litres'  => ['type' => 'number', 'label' => 'Litres',                    'required' => TRUE, 'list' => TRUE],
            'amount'  => ['type' => 'number', 'label' => 'Amount [€]',                'required' => TRUE, 'column' => 'amount', 'list' => TRUE],
            'full'    => ['type' => 'switch', 'label' => 'Full tank',                 'help' => 'Fill up to a full tank for an accurate consumption'],
        ]],
        'damage' => ['tab' => 'damage', 'label' => 'Damage and accidents', 'fields' => [
            'date'        => ['type' => 'date',     'label' => 'Date',                'required' => TRUE, 'column' => 'date', 'list' => TRUE],
            'kind'        => ['type' => 'select',   'label' => 'Kind',                'options' => ['Damage', 'Accident', 'Theft', 'Other'], 'list' => TRUE],
            'description' => ['type' => 'textarea', 'label' => 'What happened',       'required' => TRUE, 'list' => TRUE],
            'driver'      => ['type' => 'select',   'label' => 'Driver',              'options' => 'workers', 'list' => TRUE],
            'claim'       => ['type' => 'text',     'label' => 'Insurance claim',     'list' => TRUE],
            'repairCost'  => ['type' => 'number',   'label' => 'Repair cost [€]',     'list' => TRUE],
            'amount'      => ['type' => 'number',   'label' => 'Paid by the company [€]', 'column' => 'amount', 'list' => TRUE, 'help' => 'E.g. the kasko deductible; counted in the costs'],
            'state'       => ['type' => 'select',   'label' => 'State',               'options' => ['Open', 'In repair', 'Repaired', 'Closed'], 'required' => TRUE, 'column' => 'state', 'list' => TRUE],
        ]],
        'fine' => ['tab' => 'damage', 'label' => 'Traffic fines', 'fields' => [
            'date'    => ['type' => 'date',   'label' => 'Date',                      'required' => TRUE, 'column' => 'date', 'list' => TRUE],
            'place'   => ['type' => 'text',   'label' => 'Place',                     'list' => TRUE],
            'offence' => ['type' => 'text',   'label' => 'Offence',                   'required' => TRUE, 'list' => TRUE],
            'driver'  => ['type' => 'select', 'label' => 'Driver',                    'options' => 'workers', 'list' => TRUE],
            'fineAmount' => ['type' => 'number', 'label' => 'Amount [€]',             'required' => TRUE, 'list' => TRUE],
            'paidBy'  => ['type' => 'select', 'label' => 'Paid by',                   'options' => ['Driver', 'Company'], 'list' => TRUE],
            'amount'  => ['type' => 'number', 'label' => 'Cost of the company [€]',   'column' => 'amount', 'list' => TRUE, 'help' => 'Only what the company pays; counted in the costs'],
            'state'   => ['type' => 'select', 'label' => 'State',                     'options' => ['Open', 'Paid'], 'required' => TRUE, 'column' => 'state', 'list' => TRUE],
        ]],
    ];

    /**Columns of company_vehicle_records a list field can use */
    public const RECORD_COLUMNS = ['date', 'due_at', 'km', 'amount', 'state'];

    /**Types a list field can have */
    public const RECORD_FIELD_TYPES = ['text', 'textarea', 'number', 'date', 'select', 'switch', 'file'];

    /**Name of the customization file: customize/{company}/vehicle_fields.json */
    public const CUSTOMIZE_FILE = 'vehicle_fields';

    /**Problem reading the company's file (e.g. invalid JSON), shown in the warnings */
    private ?string $loadError = NULL;

    /**
     * The company's customization from the customize folder, NULL when it has none (= show everything).
     */
    public function getCompanyConfig(): ?array
    {
        $this->loadError = NULL;
        try {
            return CustomizeService::get(self::CUSTOMIZE_FILE);
        } catch (\Throwable $th) {
            $this->loadError = $th->getMessage() . ' - everything is shown until it is fixed.';
            return NULL;
        }
    }

    /**Path of the active company's customization file (it may not exist yet) */
    public function companyFilePath(): string
    {
        return CustomizeService::filePath(self::CUSTOMIZE_FILE);
    }

    /**
     * All visible field definitions, flat: [field => definition] (with the tab in it).
     */
    public function visibleFields(?array $config = NULL): array
    {
        $flat = [];
        foreach ($this->resolve($config)['fields'] as $tab => $fields) {
            foreach ($fields as $field => $definition) $flat[$field] = $definition + ['tab' => $tab];
        }
        return $flat;
    }

    /**
     * The visible definition of one list, NULL when the company doesn't use it.
     */
    public function visibleRecord(string $type, ?array $config = NULL): ?array
    {
        foreach ($this->resolve($config)['records'] as $records) {
            if (isset($records[$type])) return $records[$type];
        }
        return NULL;
    }

    /**Can a field be on this tab? */
    public static function isFieldTab(string $tab): bool
    {
        return isset(self::TABS[$tab]) && !in_array($tab, self::NO_FIELD_TABS, TRUE);
    }

    /**
     * Apply a config to the catalogs.
     *
     * @param array|null $config NULL = the company's config (getCompanyConfig()), [] = everything
     * @return array [
     *   'tabs'     => [tab => label]                                (visible tabs, in order),
     *   'fields'   => [tab => [field => definition]]                (visible fields per tab, in order),
     *   'records'  => [tab => [type => ['label', 'fields' => [...]]]] (visible lists per tab),
     *   'warnings' => [...]                                         (parts of the config that were ignored)
     * ]
     * field definition: ['no', 'group', 'type', 'label', 'options', 'help', 'required', 'custom']
     */
    public function resolve(?array $config = NULL): array
    {
        $config ??= $this->getCompanyConfig() ?? [];
        $warnings = $this->loadError ? [$this->loadError] : [];

        /**1. The catalog as definitions */
        $definitions = [];
        foreach (self::CATALOG as $field => [$no, $tab, $group, $type, $label, $options, $help]) {
            $definitions[$field] = compact('no', 'tab', 'group', 'type', 'label', 'options', 'help')
                + ['required' => in_array($field, self::CORE_FIELDS, TRUE), 'custom' => FALSE];
        }

        /**2. The company's own fields */
        $no = count(self::CATALOG);
        foreach ((array) ($config['custom'] ?? []) as $field => $custom) {
            if (isset($definitions[$field])) {
                $warnings[] = "custom.$field: a field with this name exists, use fields.$field to change it.";
                continue;
            }
            if (!is_array($custom)) continue;
            $type = $custom['type'] ?? 'text';
            if (!in_array($type, self::FIELD_TYPES, TRUE)) {
                $warnings[] = "custom.$field: unknown type \"$type\", ignored.";
                continue;
            }
            $tab = $custom['tab'] ?? 'basic';
            if (!self::isFieldTab($tab)) {
                $warnings[] = "custom.$field: unknown tab \"$tab\", ignored.";
                continue;
            }
            $definitions[$field] = [
                'no'       => ++$no,
                'tab'      => $tab,
                'group'    => (string) ($custom['group'] ?? self::CUSTOM_GROUP),
                'type'     => $type,
                'label'    => (string) ($custom['label'] ?? $field),
                'options'  => is_array($custom['options'] ?? NULL) ? array_values($custom['options']) : NULL,
                'help'     => $custom['help'] ?? NULL,
                'required' => (bool) ($custom['required'] ?? FALSE),
                'custom'   => TRUE,
            ];
        }

        /**3. "only": a whitelist */
        if (isset($config['only'])) {
            $only = array_merge((array) $config['only'], self::CORE_FIELDS, array_keys((array) ($config['custom'] ?? [])));
            foreach (array_diff((array) $config['only'], array_keys($definitions)) as $unknown) $warnings[] = "only: unknown field \"$unknown\".";
            $definitions = array_intersect_key($definitions, array_flip($only));
        }

        /**4. Per field: hide / change */
        foreach ((array) ($config['fields'] ?? []) as $field => $change) {
            if (!isset($definitions[$field])) {
                if (!isset(self::CATALOG[$field])) $warnings[] = "fields.$field: unknown field.";
                continue;
            }
            if ($change === FALSE) {
                if (in_array($field, self::CORE_FIELDS, TRUE)) {
                    $warnings[] = "fields.$field: core field, can't be hidden.";
                    continue;
                }
                unset($definitions[$field]);
                continue;
            }
            if (!is_array($change)) continue;
            foreach (['label', 'help'] as $attribute) {
                if (array_key_exists($attribute, $change)) $definitions[$field][$attribute] = $change[$attribute];
            }
            /**Options: only for a field with a list (the workers / sites come from the database) */
            if (array_key_exists('options', $change)) {
                if (is_array($definitions[$field]['options']) && is_array($change['options'])) $definitions[$field]['options'] = array_values($change['options']);
                else $warnings[] = "fields.$field.options: this field has no list of options.";
            }
            if (array_key_exists('required', $change)) {
                if (in_array($field, self::CORE_FIELDS, TRUE) && !$change['required']) $warnings[] = "fields.$field.required: core field, always required.";
                else $definitions[$field]['required'] = (bool) $change['required'];
            }
            if (isset($change['tab'])) {
                if (self::isFieldTab((string) $change['tab'])) $definitions[$field]['tab'] = $change['tab'];
                else $warnings[] = "fields.$field.tab: unknown tab \"{$change['tab']}\".";
            }
        }

        /**5. Lists: hide / rename / change their fields */
        $records = [];
        foreach (self::RECORDS as $type => $record) {
            $change = $config['records'][$type] ?? NULL;
            if ($change === FALSE) continue;
            $change = is_array($change) ? $change : [];
            $fields = [];
            foreach ($record['fields'] as $field => $definition) {
                $definition += ['options' => NULL, 'required' => FALSE, 'column' => NULL, 'list' => FALSE, 'help' => NULL];
                $fieldChange = $change['fields'][$field] ?? NULL;
                if ($fieldChange === FALSE) {
                    if ($definition['required']) {
                        $warnings[] = "records.$type.fields.$field: required field of the list, can't be hidden.";
                    } else {
                        continue;
                    }
                }
                if (is_array($fieldChange)) {
                    foreach (['label', 'help'] as $attribute) {
                        if (array_key_exists($attribute, $fieldChange)) $definition[$attribute] = $fieldChange[$attribute];
                    }
                    if (array_key_exists('options', $fieldChange)) {
                        if (is_array($definition['options']) && is_array($fieldChange['options'])) $definition['options'] = array_values($fieldChange['options']);
                        else $warnings[] = "records.$type.fields.$field.options: this field has no list of options.";
                    }
                }
                $fields[$field] = $definition;
            }
            foreach (array_diff_key((array) ($change['fields'] ?? []), $record['fields']) as $field => $ignored) {
                $warnings[] = "records.$type.fields.$field: unknown field.";
            }
            $records[$record['tab']][$type] = ['label' => (string) ($change['label'] ?? $record['label']), 'fields' => $fields];
        }
        foreach (array_diff_key((array) ($config['records'] ?? []), self::RECORDS) as $type => $ignored) $warnings[] = "records.$type: unknown list.";

        /**6. Tabs: hide / rename */
        $tabs = self::TABS;
        foreach ((array) ($config['tabs'] ?? []) as $tab => $change) {
            if (!isset($tabs[$tab])) {
                $warnings[] = "tabs.$tab: unknown tab.";
                continue;
            }
            if ($change === FALSE) {
                if (in_array($tab, self::CORE_TABS, TRUE)) {
                    $warnings[] = "tabs.$tab: core tab, can't be hidden.";
                    continue;
                }
                unset($tabs[$tab]);
            } elseif (is_array($change) && isset($change['label'])) {
                $tabs[$tab] = (string) $change['label'];
            }
        }

        /**7. Group by tab, in order; a tab with no fields and no lists isn't shown (overview / mileage always are) */
        $fields = [];
        $visibleRecords = [];
        foreach ($tabs as $tab => $label) {
            $inTab = array_filter($definitions, fn($definition) => $definition['tab'] === $tab);
            $order = array_values(array_intersect((array) ($config['order'][$tab] ?? []), array_keys($inTab)));
            $inTab = array_replace(array_flip($order), $inTab);
            if (!empty($inTab)) $fields[$tab] = array_map(fn($definition) => array_diff_key($definition, ['tab' => TRUE]), $inTab);
            if (!empty($records[$tab])) $visibleRecords[$tab] = $records[$tab];
            if (empty($inTab) && empty($records[$tab]) && !in_array($tab, self::NO_FIELD_TABS, TRUE)) unset($tabs[$tab]);
        }

        return ['tabs' => $tabs, 'fields' => $fields, 'records' => $visibleRecords, 'warnings' => $warnings];
    }
}

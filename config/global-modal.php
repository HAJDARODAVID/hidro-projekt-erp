<?php

return [
    'stable-test' => [
        'component-path' => 'components.modal.stable-testing-example',
        'header-name' => 'Stable Test Example',
        'header-style' => null,
        'max-width' => null,
        'stable' => true,
        // Name of a public method on the modal's own Livewire component
        // (components.modal.stable-testing-example). Called on that component
        // before the modal closes, and the close is held until it finishes.
        // 'before-close' => 'beforeCloseAction',
    ],
    'worker-attendance-info' => [
        'component-path' => 'modules.working-hours.components.worker-attendance-per-day',
        'header-name' => 'Attendance',
        'header-style' => null,
        'max-width' => '1050px',
        'before-close' => 'beforeCloseAction',
    ],
    'monthly-hours-report' => [
        'component-path' => 'modules.working-hours.components.monthly-hours-report-modal',
        'header-name' => 'Monthly worker hours report',
        'header-style' => null,
        'max-width' => null,
    ],
    'day-attendance-for-all-workers' => [
        'component-path' => 'modules.working-hours.components.day-attendance-for-all-workers-modal',
        'header-name' => 'Attendance / absence',
        'header-style' => null,
        'max-width' => '450px',
    ],
    'subcontractor-hours-export' => [
        'component-path' => 'modules.working-hours.components.subcontractor-hours-export-modal',
        'header-name' => 'Subcontractor hours export',
        'header-style' => null,
        'max-width' => '750px',
    ],
    'subcontractor-attendance-info' => [
        'component-path' => 'modules.working-hours.components.subcontractor-worker-attendance-per-day',
        'header-name' => 'Subcontractor attendance',
        'header-style' => null,
        'max-width' => '1050px',
        'before-close' => 'beforeCloseAction',
    ],
    'payroll-deduction' => [
        'component-path' => 'modules.finance-accounting.components.payroll-deduction',
        'header-name' => 'Payroll deduction',
        'header-style' => null,
        'max-width' => '700px',
    ],
    'payroll-worker-info' => [
        'component-path' => 'modules.finance-accounting.components.payroll-worker-info-modal',
        'header-name' => 'Worker info',
        'header-style' => null,
        'max-width' => '900px',
    ],
    'payroll-settings' => [
        'component-path' => 'modules.finance-accounting.components.payroll-settings-modal',
        'header-name' => 'Payroll settings',
        'header-style' => null,
        'max-width' => '700px',
    ],
    'create-subcontractor' => [
        'component-path' => 'modules.employees.components.create-subcontractor-modal',
        'header-name' => 'New subcontractor',
        'header-style' => null,
        'max-width' => '550px',
    ],
    'create-subcontractor-worker' => [
        'component-path' => 'modules.employees.components.create-subcontractor-worker-modal',
        'header-name' => 'New worker',
        'header-style' => null,
        'max-width' => '550px',
    ],
    'create-worker' => [
        // ACL employees.worker-info.create (the component checks it itself)
        'component-path' => 'modules.employees.components.create-worker-modal',
        'header-name' => 'New worker',
        'header-style' => null,
        'max-width' => '650px',
    ],
    'certificates-overview' => [
        // ACL employees.worker-info.certificates (the component checks it itself). Params: variant (full|card), days
        'component-path' => 'modules.employees.components.certificates-overview',
        'header-name' => 'Certificates & checks - overview',
        'header-style' => null,
        'max-width' => '1100px',
    ],
    'renew-certificate' => [
        // ACL employees.worker-info.certificates. Params: certificateId
        'component-path' => 'modules.employees.components.renew-certificate-modal',
        'header-name' => 'Renew',
        'header-style' => null,
        'max-width' => '600px',
    ],
    'create-vehicle' => [
        // ACL assets.vehicles.create (the component checks it itself)
        'component-path' => 'modules.assets.components.create-vehicle-modal',
        'header-name' => 'New vehicle',
        'header-style' => null,
        'max-width' => '650px',
    ],
    'change-vehicle-status' => [
        // ACL assets.vehicles.status (the component checks it itself). Params: vehicleId
        'component-path' => 'modules.assets.components.change-vehicle-status',
        'header-name' => 'Vehicle status',
        'header-style' => null,
        'max-width' => '450px',
    ],
    'vehicle-record' => [
        // ACL assets.vehicles.edit (the component checks it itself). Params: vehicleId, type, recordId (edit)
        'component-path' => 'modules.assets.components.vehicle-record-modal',
        'header-name' => 'Vehicle entry',
        'header-style' => null,
        'max-width' => '700px',
    ],
    'vehicle-fields-configurator' => [
        // Super admin only (the component checks it itself)
        'component-path' => 'modules.assets.components.vehicle-fields-configurator',
        'header-name' => 'Vehicle fields - customization',
        'header-style' => null,
        'max-width' => '1300px',
    ],
    'workplace-fields-configurator' => [
        // Super admin only (the component checks it itself)
        'component-path' => 'modules.employees.components.workplace-fields-configurator',
        'header-name' => 'Workplace fields - customization',
        'header-style' => null,
        'max-width' => '1300px',
    ],
];

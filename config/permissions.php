<?php
declare(strict_types=1);

// What each role may do. A route names the permission it needs (config/routes.php);
// anything not listed here is refused. '*' means everything.
return [
    'admin' => ['*'],
    'doctor' => [
        'patients.view', 'patients.manage',
        'records.view', 'records.write',
        'prescriptions.view', 'prescriptions.write',
        'vitals.view', 'vitals.write',
        'labs.view', 'labs.request',
        'surgeries.view', 'surgeries.manage',
        'pharmacy.view', 'equipment.view',
    ],
    'nurse' => [
        'patients.view', 'patients.manage',
        'records.view', 'prescriptions.view',
        'vitals.view', 'vitals.write',
        'labs.view', 'surgeries.view', 'equipment.view',
    ],
    'lab_technician' => [
        'patients.view', 'labs.view', 'labs.result',
        'vitals.view', 'vitals.write', 'equipment.view',
    ],
    'pharmacist' => [
        'patients.view', 'prescriptions.view', 'prescriptions.dispense',
        'pharmacy.view', 'pharmacy.manage', 'vendors.view',
    ],
    'accountant' => [
        'accounts.view', 'accounts.manage', 'payroll.manage',
        'vendors.view', 'vendors.manage',
    ],
];

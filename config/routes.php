<?php
declare(strict_types=1);

use App\Controllers\AuditController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\LabController;
use App\Controllers\PatientController;
use App\Controllers\PayrollController;
use App\Controllers\PrescriptionController;
use App\Controllers\ProfileController;
use App\Controllers\RecordController;
use App\Controllers\ResourceController;
use App\Controllers\StaffController;
use App\Controllers\SurgeryController;
use App\Controllers\TransferController;
use App\Controllers\VitalsController;

// name => [method, controller, action, permission]
// permission is 'public', 'auth' (any signed-in user) or a name from permissions.php.
// There is no default: a route without a permission cannot run.
$routes = [
    'login'                 => ['GET',  AuthController::class, 'loginForm', 'public'],
    'login.submit'          => ['POST', AuthController::class, 'login', 'public'],
    'logout'                => ['POST', AuthController::class, 'logout', 'auth'],
    'forgot'                => ['GET',  AuthController::class, 'forgot', 'public'],
    'forgot.submit'         => ['POST', AuthController::class, 'requestReset', 'public'],

    'dashboard'             => ['GET',  DashboardController::class, 'index', 'auth'],

    'profile'               => ['GET',  ProfileController::class, 'show', 'auth'],
    'profile.save'          => ['POST', ProfileController::class, 'save', 'auth'],
    'profile.password'      => ['GET',  ProfileController::class, 'password', 'auth'],
    'profile.password.save' => ['POST', ProfileController::class, 'savePassword', 'auth'],
    'profile.photo'         => ['POST', ProfileController::class, 'savePhoto', 'auth'],
    'avatar'                => ['GET',  ProfileController::class, 'avatar', 'auth'],

    'patients'              => ['GET',  PatientController::class, 'index', 'patients.view'],
    'patients.show'         => ['GET',  PatientController::class, 'show', 'patients.view'],
    'patients.create'       => ['GET',  PatientController::class, 'create', 'patients.manage'],
    'patients.store'        => ['POST', PatientController::class, 'store', 'patients.manage'],
    'patients.edit'         => ['GET',  PatientController::class, 'edit', 'patients.manage'],
    'patients.update'       => ['POST', PatientController::class, 'update', 'patients.manage'],
    'patients.discharge'    => ['GET',  PatientController::class, 'dischargeForm', 'patients.manage'],
    'patients.discharge.save' => ['POST', PatientController::class, 'discharge', 'patients.manage'],
    'patients.readmit'      => ['GET',  PatientController::class, 'readmitForm', 'patients.manage'],
    'patients.readmit.save' => ['POST', PatientController::class, 'readmit', 'patients.manage'],
    'patients.archive'      => ['POST', PatientController::class, 'archive', 'patients.archive'],
    'patients.restore'      => ['POST', PatientController::class, 'restore', 'patients.archive'],

    'transfers'             => ['GET',  TransferController::class, 'index', 'patients.view'],
    'transfers.create'      => ['GET',  TransferController::class, 'create', 'patients.manage'],
    'transfers.store'       => ['POST', TransferController::class, 'store', 'patients.manage'],
    'transfers.complete'    => ['POST', TransferController::class, 'complete', 'patients.manage'],
    'transfers.cancel'      => ['POST', TransferController::class, 'cancel', 'patients.manage'],

    'records'               => ['GET',  RecordController::class, 'index', 'records.view'],
    'records.show'          => ['GET',  RecordController::class, 'show', 'records.view'],
    'records.create'        => ['GET',  RecordController::class, 'create', 'records.write'],
    'records.store'         => ['POST', RecordController::class, 'store', 'records.write'],
    'records.edit'          => ['GET',  RecordController::class, 'edit', 'records.write'],
    'records.update'        => ['POST', RecordController::class, 'update', 'records.write'],

    'prescriptions'          => ['GET',  PrescriptionController::class, 'index', 'prescriptions.view'],
    'prescriptions.show'     => ['GET',  PrescriptionController::class, 'show', 'prescriptions.view'],
    'prescriptions.create'   => ['GET',  PrescriptionController::class, 'create', 'prescriptions.write'],
    'prescriptions.store'    => ['POST', PrescriptionController::class, 'store', 'prescriptions.write'],
    'prescriptions.cancel'   => ['POST', PrescriptionController::class, 'cancel', 'prescriptions.write'],
    'prescriptions.dispense' => ['POST', PrescriptionController::class, 'dispense', 'prescriptions.dispense'],

    'vitals.create'         => ['GET',  VitalsController::class, 'create', 'vitals.write'],
    'vitals.store'          => ['POST', VitalsController::class, 'store', 'vitals.write'],
    'vitals.staff'          => ['GET',  VitalsController::class, 'staff', 'staff.view'],
    'vitals.staff.create'   => ['GET',  VitalsController::class, 'createStaff', 'staff.manage'],
    'vitals.staff.store'    => ['POST', VitalsController::class, 'storeStaff', 'staff.manage'],

    'labs'                  => ['GET',  LabController::class, 'index', 'labs.view'],
    'labs.show'             => ['GET',  LabController::class, 'show', 'labs.view'],
    'labs.create'           => ['GET',  LabController::class, 'create', 'labs.request'],
    'labs.store'            => ['POST', LabController::class, 'store', 'labs.request'],
    'labs.result'           => ['GET',  LabController::class, 'resultForm', 'labs.result'],
    'labs.result.save'      => ['POST', LabController::class, 'saveResult', 'labs.result'],

    'surgeries'             => ['GET',  SurgeryController::class, 'index', 'surgeries.view'],
    'surgeries.create'      => ['GET',  SurgeryController::class, 'create', 'surgeries.manage'],
    'surgeries.store'       => ['POST', SurgeryController::class, 'store', 'surgeries.manage'],
    'surgeries.edit'        => ['GET',  SurgeryController::class, 'edit', 'surgeries.manage'],
    'surgeries.update'      => ['POST', SurgeryController::class, 'update', 'surgeries.manage'],

    'staff'                 => ['GET',  StaffController::class, 'index', 'staff.view'],
    'staff.create'          => ['GET',  StaffController::class, 'create', 'staff.manage'],
    'staff.store'           => ['POST', StaffController::class, 'store', 'staff.manage'],
    'staff.edit'            => ['GET',  StaffController::class, 'edit', 'staff.manage'],
    'staff.update'          => ['POST', StaffController::class, 'update', 'staff.manage'],
    'staff.toggle'          => ['POST', StaffController::class, 'toggle', 'staff.manage'],
    'staff.reset'           => ['POST', StaffController::class, 'resetPassword', 'staff.manage'],
    'staff.requests'        => ['GET',  StaffController::class, 'requests', 'staff.manage'],

    'payroll'               => ['GET',  PayrollController::class, 'index', 'payroll.manage'],
    'payroll.create'        => ['GET',  PayrollController::class, 'create', 'payroll.manage'],
    'payroll.store'         => ['POST', PayrollController::class, 'store', 'payroll.manage'],
    'payroll.edit'          => ['GET',  PayrollController::class, 'edit', 'payroll.manage'],
    'payroll.update'        => ['POST', PayrollController::class, 'update', 'payroll.manage'],
    'payroll.pay'           => ['POST', PayrollController::class, 'pay', 'payroll.manage'],
    'payslips'              => ['GET',  PayrollController::class, 'mine', 'auth'],
    'payslips.show'         => ['GET',  PayrollController::class, 'show', 'auth'], // owner or payroll.manage

    'audit'                 => ['GET',  AuditController::class, 'index', 'audit.view'],
];

// The simple tables share one controller; each is described in config/resources.php.
foreach (require __DIR__ . '/resources.php' as $name => $resource) {
    $routes += [
        $name           => ['GET',  ResourceController::class, 'index', "{$resource['area']}.view", $name],
        "$name.create"  => ['GET',  ResourceController::class, 'create', "{$resource['area']}.manage", $name],
        "$name.store"   => ['POST', ResourceController::class, 'store', "{$resource['area']}.manage", $name],
        "$name.edit"    => ['GET',  ResourceController::class, 'edit', "{$resource['area']}.manage", $name],
        "$name.update"  => ['POST', ResourceController::class, 'update', "{$resource['area']}.manage", $name],
        "$name.delete"  => ['POST', ResourceController::class, 'delete', "{$resource['area']}.manage", $name],
    ];
}

return $routes;

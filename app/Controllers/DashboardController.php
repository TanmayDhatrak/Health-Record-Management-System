<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Db;
use App\Core\View;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $count = static fn(string $sql): int => (int) Db::value("SELECT COUNT(*) FROM $sql");
        $tiles = [];
        $visits = $recent = $lowStock = null;

        if (can('patients.view')) {
            $active = "patients WHERE archived_at IS NULL AND status = 'active'";
            $tiles[] = ['Inpatients', $count("$active AND patient_type = 'inpatient'"), url('patients', ['type' => 'inpatient', 'status' => 'active'])];
            $tiles[] = ['Outpatients', $count("$active AND patient_type = 'outpatient'"), url('patients', ['type' => 'outpatient', 'status' => 'active'])];
            $recent = Db::all('SELECT * FROM patients WHERE archived_at IS NULL ORDER BY created_at DESC, id DESC LIMIT 6');
            $found = Db::pairs('SELECT DATE(started_at), COUNT(*) FROM visits WHERE started_at >= ? GROUP BY DATE(started_at)', [date('Y-m-d', strtotime('-13 days'))]);
            $visits = [];
            for ($i = 13; $i >= 0; $i--) {
                $day = date('Y-m-d', strtotime("-$i days"));
                $visits[$day] = (int) ($found[$day] ?? 0);
            }
        }
        if (can('labs.view')) {
            $tiles[] = ['Lab tests waiting', $count("lab_tests WHERE status = 'requested'"), url('labs', ['status' => 'requested'])];
        }
        if (can('prescriptions.view')) {
            $tiles[] = ['Prescriptions to dispense', $count("prescriptions WHERE status = 'pending'"), url('prescriptions', ['status' => 'pending'])];
        }
        if (can('pharmacy.view')) {
            $tiles[] = ['Medicines low on stock', $count('medicines WHERE quantity <= reorder_level'), url('medicines', ['stock' => 'low_stock'])];
            $lowStock = Db::all('SELECT id, name, quantity, reorder_level FROM medicines WHERE quantity <= reorder_level ORDER BY quantity LIMIT 6');
        }
        if (can('payroll.manage')) {
            $tiles[] = ['Payrolls to pay', $count("payrolls WHERE status = 'pending'"), url('payroll', ['status' => 'pending'])];
        }
        if (can('staff.manage')) {
            $tiles[] = ['Active staff', $count('users WHERE is_active = 1'), url('staff', ['active' => '1'])];
            $tiles[] = ['Password requests', $count("password_requests WHERE status = 'pending'"), url('staff.requests')];
        }
        return View::render('dashboard', ['title' => 'Dashboard'] + compact('tiles', 'visits', 'recent', 'lowStock'));
    }
}

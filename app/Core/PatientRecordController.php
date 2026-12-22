<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\PatientController;

/** Shared parts of the controllers whose rows belong to a patient. */
abstract class PatientRecordController extends Controller
{
    protected const PATIENT_NAME = "CONCAT(p.first_name, ' ', p.last_name) AS patient, p.patient_number";
    protected const PATIENT_SEARCH = ['p.first_name', 'p.last_name', 'p.patient_number'];

    /** The patient named by ?patient=, for adding something to their file. */
    protected function subject(): array
    {
        return PatientController::patient($this->id('patient'), true);
    }

    protected function patientForm(string $title, array $fields, string $route, array $patient, string $tab, array $values, array $errors, array $extra = []): string
    {
        return $this->form($title, $fields, url($route, ['patient' => $patient['id']]), self::patientUrl($patient['id'], $tab), $values, $errors, ['patient' => $patient] + $extra);
    }

    protected static function patientUrl(int|string $id, string $tab): string
    {
        return url('patients.show', ['id' => $id, 'tab' => $tab]);
    }

    /** List column linking to the patient's file. */
    protected static function patientColumn(string $tab): array
    {
        return ['Patient', 'text', static fn(array $r): ?string => can('patients.view') ? self::patientUrl($r['patient_id'], $tab) : null];
    }
}

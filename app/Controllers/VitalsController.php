<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Form;
use App\Core\Listing;
use App\Core\PatientRecordController;

final class VitalsController extends PatientRecordController
{
    // Limits only catch typing mistakes. They say nothing about what is clinically normal.
    private const FIELDS = [
        'temperature' => ['label' => 'Body temperature (°C)', 'type' => 'decimal', 'scale' => 1, 'min' => 20, 'max' => 45, 'required' => true],
        'pulse' => ['label' => 'Heart rate (beats per minute)', 'type' => 'int', 'min' => 0, 'max' => 350, 'required' => true],
        'respiratory_rate' => ['label' => 'Respiratory rate (breaths per minute)', 'type' => 'int', 'min' => 0, 'max' => 120, 'required' => true],
        'systolic' => ['label' => 'Blood pressure, systolic (mmHg)', 'type' => 'int', 'min' => 0, 'max' => 350, 'required' => true],
        'diastolic' => ['label' => 'Blood pressure, diastolic (mmHg)', 'type' => 'int', 'min' => 0, 'max' => 250, 'required' => true],
    ];

    public function create(array $values = [], array $errors = []): string
    {
        return $this->patientForm('Record vitals', self::FIELDS, 'vitals.store', $this->subject(), can('vitals.view') ? 'vitals' : 'overview', $values, $errors);
    }

    public function store(): string
    {
        $patient = $this->subject();
        [$data, $errors] = $this->read();
        if ($errors) {
            return $this->create($_POST, $errors);
        }
        Audit::log('vitals.create', Db::insert('vitals', $data + ['patient_id' => $patient['id'], 'recorded_by' => Auth::id()]));
        return $this->redirect('patients.show', ['id' => $patient['id'], 'tab' => 'vitals'], 'Vitals recorded.');
    }

    public function staff(): string
    {
        return Listing::render([
            'title' => 'Staff vitals',
            'select' => "t.*, CONCAT(t.systolic, '/', t.diastolic) AS pressure, CONCAT(u.first_name, ' ', u.last_name) AS name, u.staff_number",
            'from' => 'vitals t JOIN users u ON u.id = t.staff_id',
            'search' => ['u.first_name', 'u.last_name', 'u.staff_number'],
            'order' => 't.recorded_at DESC, t.id DESC',
            'columns' => [
                'name' => ['Staff member'], 'staff_number' => ['Number'], 'temperature' => ['Temperature (°C)', 'number'], 'pulse' => ['Pulse', 'number'],
                'respiratory_rate' => ['Resp. rate', 'number'], 'pressure' => ['Blood pressure'], 'recorded_at' => ['Recorded', 'datetime'],
            ],
            'note' => can('staff.manage') ? 'To record vitals for a staff member, use the Staff list.' : null,
        ]);
    }

    public function createStaff(array $values = [], array $errors = []): string
    {
        $person = $this->person();
        return $this->form("Record vitals for {$person['first_name']} {$person['last_name']}", self::FIELDS, url('vitals.staff.store', ['id' => $person['id']]), url('staff'), $values, $errors);
    }

    public function storeStaff(): string
    {
        $person = $this->person();
        [$data, $errors] = $this->read();
        if ($errors) {
            return $this->createStaff($_POST, $errors);
        }
        Audit::log('vitals.staff', Db::insert('vitals', $data + ['staff_id' => $person['id'], 'recorded_by' => Auth::id()]));
        return $this->redirect('vitals.staff', [], 'Vitals recorded.');
    }

    private function read(): array
    {
        [$data, $errors] = Form::validate(self::FIELDS, $_POST);
        if (!$errors && $data['diastolic'] > $data['systolic']) {
            $errors['diastolic'] = 'Diastolic cannot be higher than systolic.';
        }
        return [$data, $errors];
    }

    private function person(): array
    {
        return $this->find('SELECT * FROM users WHERE id = ?');
    }
}

<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Form;
use App\Core\Listing;
use App\Core\PatientRecordController;

final class SurgeryController extends PatientRecordController
{
    private function fields(int $currentSurgeon = 0): array
    {
        return [
            'procedure_name' => ['label' => 'Procedure', 'required' => true, 'max' => 255, 'wide' => true],
            'surgeon_id' => ['label' => 'Surgeon', 'type' => 'select', 'required' => true, 'options' => static fn() => Db::pairs(
                "SELECT id, CONCAT(first_name, ' ', last_name) FROM users WHERE (role = 'doctor' AND is_active = 1) OR id = ? ORDER BY first_name, last_name", [$currentSurgeon]
            )],
            'scheduled_at' => ['label' => 'Date and time', 'type' => 'datetime-local', 'required' => true],
            'status' => ['label' => 'Status', 'type' => 'select', 'required' => true, 'default' => 'scheduled', 'options' => Form::choices('scheduled', 'in_progress', 'successful', 'unsuccessful', 'cancelled')],
            'notes' => ['label' => 'Notes', 'type' => 'textarea'],
        ];
    }

    public function index(): string
    {
        $manage = can('surgeries.manage');
        return Listing::render([
            'title' => 'Surgery',
            'select' => 't.*, ' . self::PATIENT_NAME . ", CONCAT(u.first_name, ' ', u.last_name) AS surgeon",
            'from' => 'surgeries t JOIN patients p ON p.id = t.patient_id JOIN users u ON u.id = t.surgeon_id',
            'where' => ['p.archived_at IS NULL' => []],
            'search' => [...self::PATIENT_SEARCH, 't.surgery_number', 't.procedure_name', 'u.first_name', 'u.last_name'],
            'order' => 't.scheduled_at DESC, t.id DESC',
            'filters' => ['status' => ['t.status', 'Status', $this->fields()['status']['options']]],
            'columns' => [
                'surgery_number' => ['Surgery'], 'patient' => self::patientColumn('surgeries'), 'patient_number' => ['Patient number'],
                'procedure_name' => ['Procedure'], 'surgeon' => ['Surgeon'], 'scheduled_at' => ['Date', 'datetime'], 'status' => ['Status', 'badge'],
            ],
            'actions' => $manage ? static fn(array $r): string => '<a class="btn btn-small" href="' . e(url('surgeries.edit', ['id' => $r['id']])) . '">Update</a>' : null,
            'note' => $manage ? 'To schedule a surgery, open the patient first.' : null,
        ]);
    }

    public function create(array $values = [], array $errors = []): string
    {
        return $this->patientForm('Schedule surgery', $this->fields(), 'surgeries.store', $this->subject(), 'surgeries', $values, $errors);
    }

    public function store(): string
    {
        $patient = $this->subject();
        [$data, $errors] = Form::validate($this->fields(), $_POST);
        if ($errors) {
            return $this->create($_POST, $errors);
        }
        Audit::log('surgeries.create', Db::insert('surgeries', $data + [
            'surgery_number' => Db::reference('surgeries', 'surgery_number', 'SUR'),
            'patient_id' => $patient['id'],
        ]));
        return $this->redirect('patients.show', ['id' => $patient['id'], 'tab' => 'surgeries'], 'Surgery saved.');
    }

    public function edit(array $values = [], array $errors = []): string
    {
        [$surgery, $patient] = $this->surgery();
        return $this->form("Update {$surgery['surgery_number']}", $this->fields((int) $surgery['surgeon_id']), url('surgeries.update', ['id' => $surgery['id']]),
            self::patientUrl($patient['id'], 'surgeries'), $values ?: $surgery, $errors, ['patient' => $patient]);
    }

    public function update(): string
    {
        [$surgery, $patient] = $this->surgery();
        [$data, $errors] = Form::validate($this->fields((int) $surgery['surgeon_id']), $_POST);
        if ($errors) {
            return $this->edit($_POST, $errors);
        }
        Db::update('surgeries', (int) $surgery['id'], $data);
        Audit::log('surgeries.update', (int) $surgery['id'], $data['status']);
        return $this->redirect('patients.show', ['id' => $patient['id'], 'tab' => 'surgeries'], 'Surgery updated.');
    }

    private function surgery(): array
    {
        $surgery = $this->find('SELECT * FROM surgeries WHERE id = ?');
        return [$surgery, PatientController::patient((int) $surgery['patient_id'], true)];
    }
}

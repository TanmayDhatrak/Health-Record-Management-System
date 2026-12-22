<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Form;
use App\Core\HttpException;
use App\Core\Listing;
use App\Core\PatientRecordController;
use App\Core\View;

final class RecordController extends PatientRecordController
{
    private const FIELDS = [
        'diagnosis' => ['label' => 'Diagnosis', 'required' => true, 'max' => 255, 'wide' => true],
        'notes' => ['label' => 'Clinical notes', 'type' => 'textarea', 'required' => true],
        'treatment' => ['label' => 'Treatment', 'type' => 'textarea'],
    ];

    public function index(): string
    {
        return Listing::render([
            'title' => 'Medical records',
            'select' => 't.*, ' . self::PATIENT_NAME . ", CONCAT(u.first_name, ' ', u.last_name) AS author",
            'from' => 'medical_records t JOIN patients p ON p.id = t.patient_id JOIN users u ON u.id = t.author_id',
            'where' => ['p.archived_at IS NULL' => []],
            'search' => [...self::PATIENT_SEARCH, 't.record_number', 't.diagnosis'],
            'order' => 't.created_at DESC, t.id DESC',
            'columns' => [
                'record_number' => ['Record', 'text', static fn($r) => url('records.show', ['id' => $r['id']])],
                'patient' => self::patientColumn('records'), 'patient_number' => ['Patient number'],
                'diagnosis' => ['Diagnosis'], 'author' => ['Author'], 'created_at' => ['Date', 'date'],
            ],
            'note' => can('records.write') ? 'To add a record, open the patient first.' : null,
        ]);
    }

    public function show(): string
    {
        $record = $this->record();
        Audit::log('records.view', (int) $record['id']);
        return View::render('clinical/record', [
            'title' => "Medical record {$record['record_number']}",
            'record' => $record,
            'patient' => PatientController::patient((int) $record['patient_id']),
            'editable' => $this->mayEdit($record),
        ]);
    }

    public function create(array $values = [], array $errors = []): string
    {
        return $this->patientForm('Add medical record', self::FIELDS, 'records.store', $this->subject(), 'records', $values, $errors);
    }

    public function store(): string
    {
        $patient = $this->subject();
        [$data, $errors] = Form::validate(self::FIELDS, $_POST);
        if ($errors) {
            return $this->create($_POST, $errors);
        }
        $id = Db::insert('medical_records', $data + [
            'record_number' => Db::reference('medical_records', 'record_number', 'REC'),
            'patient_id' => $patient['id'],
            'author_id' => Auth::id(),
        ]);
        Audit::log('records.create', $id);
        return $this->redirect('patients.show', ['id' => $patient['id'], 'tab' => 'records'], 'Medical record added.');
    }

    public function edit(array $values = [], array $errors = []): string
    {
        $record = $this->editable();
        $id = ['id' => $record['id']];
        return $this->form("Edit {$record['record_number']}", self::FIELDS, url('records.update', $id), url('records.show', $id), $values ?: $record, $errors);
    }

    public function update(): string
    {
        $id = (int) $this->editable()['id'];
        [$data, $errors] = Form::validate(self::FIELDS, $_POST);
        if ($errors) {
            return $this->edit($_POST, $errors);
        }
        Db::update('medical_records', $id, $data + ['updated_at' => date('Y-m-d H:i:s')]);
        Audit::log('records.update', $id);
        return $this->redirect('records.show', ['id' => $id], 'Medical record updated.');
    }

    private function record(): array
    {
        return $this->find("SELECT t.*, CONCAT(u.first_name, ' ', u.last_name) AS author FROM medical_records t JOIN users u ON u.id = t.author_id WHERE t.id = ?");
    }

    private function editable(): array
    {
        $record = $this->record();
        PatientController::patient((int) $record['patient_id'], true);
        return $this->mayEdit($record) ? $record : throw new HttpException(403, 'Only the author or an administrator can change this record.');
    }

    private function mayEdit(array $record): bool
    {
        return can('records.write') && ((int) $record['author_id'] === Auth::id() || Auth::user()['role'] === 'admin');
    }
}

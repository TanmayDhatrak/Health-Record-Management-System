<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Form;
use App\Core\Listing;
use App\Core\PatientRecordController;
use App\Core\View;

final class LabController extends PatientRecordController
{
    private const REQUEST = ['tests' => ['label' => 'Tests requested', 'type' => 'textarea', 'required' => true, 'help' => 'One test per line.']];
    private const RESULT = ['results' => ['label' => 'Results', 'type' => 'textarea', 'required' => true]];

    public function index(): string
    {
        return Listing::render([
            'title' => 'Laboratory tests',
            'select' => 't.*, ' . self::PATIENT_NAME . ", CONCAT(u.first_name, ' ', u.last_name) AS requester",
            'from' => 'lab_tests t JOIN patients p ON p.id = t.patient_id JOIN users u ON u.id = t.requested_by',
            'where' => ['p.archived_at IS NULL' => []],
            'search' => [...self::PATIENT_SEARCH, 't.lab_number', 't.tests'],
            'order' => "t.status = 'requested' DESC, t.requested_at DESC, t.id DESC",
            'filters' => ['status' => ['t.status', 'Status', Form::choices('requested', 'completed')]],
            'columns' => [
                'lab_number' => ['Test', 'text', static fn($r) => url('labs.show', ['id' => $r['id']])],
                'patient' => self::patientColumn('labs'), 'patient_number' => ['Patient number'], 'tests' => ['Tests', 'excerpt'],
                'requester' => ['Requested by'], 'requested_at' => ['Requested', 'date'], 'status' => ['Status', 'badge'],
            ],
            'note' => can('labs.request') ? 'To request a test, open the patient first.' : null,
        ]);
    }

    public function show(): string
    {
        $test = $this->test();
        Audit::log('labs.view', (int) $test['id']);
        return View::render('clinical/lab', [
            'title' => "Laboratory test {$test['lab_number']}",
            'test' => $test,
            'patient' => PatientController::patient((int) $test['patient_id']),
        ]);
    }

    public function create(array $values = [], array $errors = []): string
    {
        return $this->patientForm('Request laboratory test', self::REQUEST, 'labs.store', $this->subject(), 'labs', $values, $errors, ['submit' => 'Send request']);
    }

    public function store(): string
    {
        $patient = $this->subject();
        [$data, $errors] = Form::validate(self::REQUEST, $_POST);
        if ($errors) {
            return $this->create($_POST, $errors);
        }
        Audit::log('labs.request', Db::insert('lab_tests', $data + [
            'lab_number' => Db::reference('lab_tests', 'lab_number', 'LAB'),
            'patient_id' => $patient['id'],
            'requested_by' => Auth::id(),
        ]));
        return $this->redirect('patients.show', ['id' => $patient['id'], 'tab' => 'labs'], 'Laboratory test requested.');
    }

    public function resultForm(array $values = [], array $errors = []): string
    {
        $test = $this->test();
        $patient = PatientController::patient((int) $test['patient_id'], true);
        $id = ['id' => $test['id']];
        return $this->form("Results for {$test['lab_number']}", self::RESULT, url('labs.result.save', $id), url('labs.show', $id), $values ?: $test, $errors, [
            'intro' => "Tests requested:\n{$test['tests']}", 'patient' => $patient, 'submit' => 'Save results',
        ]);
    }

    public function saveResult(): string
    {
        $test = $this->test();
        PatientController::patient((int) $test['patient_id'], true);
        [$data, $errors] = Form::validate(self::RESULT, $_POST);
        if ($errors) {
            return $this->resultForm($_POST, $errors);
        }
        Db::update('lab_tests', (int) $test['id'], $data + ['status' => 'completed', 'completed_by' => Auth::id(), 'completed_at' => date('Y-m-d H:i:s')]);
        Audit::log($test['status'] === 'completed' ? 'labs.amend' : 'labs.result', (int) $test['id']);
        return $this->redirect('labs.show', ['id' => $test['id']], 'Results saved.');
    }

    private function test(): array
    {
        return $this->find("SELECT t.*, CONCAT(u.first_name, ' ', u.last_name) AS requester, CONCAT(c.first_name, ' ', c.last_name) AS completer
            FROM lab_tests t JOIN users u ON u.id = t.requested_by LEFT JOIN users c ON c.id = t.completed_by WHERE t.id = ?");
    }
}

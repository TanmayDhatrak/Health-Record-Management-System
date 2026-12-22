<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Form;
use App\Core\Listing;
use App\Core\PatientRecordController;

final class TransferController extends PatientRecordController
{
    private const FIELDS = [
        'hospital' => ['label' => 'Receiving hospital', 'required' => true],
        'transfer_date' => ['label' => 'Transfer date', 'type' => 'date', 'required' => true],
        'reason' => ['label' => 'Reason', 'type' => 'textarea'],
    ];

    public function index(): string
    {
        return Listing::render([
            'title' => 'Transfers',
            'select' => 't.*, ' . self::PATIENT_NAME,
            'from' => 'transfers t JOIN patients p ON p.id = t.patient_id',
            'where' => ['p.archived_at IS NULL' => []],
            'search' => [...self::PATIENT_SEARCH, 't.hospital'],
            'order' => 't.transfer_date DESC, t.id DESC',
            'filters' => ['status' => ['t.status', 'Status', Form::choices('pending', 'completed', 'cancelled')]],
            'columns' => [
                'patient' => self::patientColumn('overview'), 'patient_number' => ['Patient number'], 'hospital' => ['Receiving hospital'],
                'transfer_date' => ['Date', 'date'], 'status' => ['Status', 'badge'],
            ],
            'actions' => can('patients.manage') ? static fn(array $r): string => $r['status'] !== 'pending' ? '' :
                post_button('transfers.complete', ['id' => $r['id']], 'Complete', 'btn btn-small', "Mark {$r['patient']} as transferred to {$r['hospital']}? This ends the current visit.")
                . ' ' . post_button('transfers.cancel', ['id' => $r['id']], 'Cancel', 'btn btn-small btn-danger', 'Cancel this transfer?') : null,
        ]);
    }

    public function create(array $values = [], array $errors = []): string
    {
        $patient = $this->subject();
        return $patient['status'] === 'active'
            ? $this->patientForm('Transfer patient', self::FIELDS, 'transfers.store', $patient, 'overview', $values, $errors)
            : $this->notActive($patient);
    }

    public function store(): string
    {
        $patient = $this->subject();
        if ($patient['status'] !== 'active') {
            return $this->notActive($patient);
        }
        [$data, $errors] = Form::validate(self::FIELDS, $_POST);
        if ($errors) {
            return $this->create($_POST, $errors);
        }
        Audit::log('transfers.create', Db::insert('transfers', $data + ['patient_id' => $patient['id']]));
        return $this->redirect('transfers', [], 'Transfer added. Mark it complete once the patient has left.');
    }

    public function complete(): string
    {
        $transfer = $this->find('SELECT * FROM transfers WHERE id = ?');
        PatientController::patient((int) $transfer['patient_id'], true);
        $done = Db::transaction(static function () use ($transfer): bool {
            $changed = Db::run("UPDATE transfers SET status = 'completed' WHERE id = ? AND status = 'pending'", [$transfer['id']]);
            return $changed->rowCount() === 1
                && PatientController::endVisit((int) $transfer['patient_id'], 'transferred', "Transferred to {$transfer['hospital']}");
        });
        return $done
            ? $this->redirect('transfers', [], 'Transfer completed.')
            : $this->redirect('transfers', [], null, 'This transfer can no longer be completed.');
    }

    public function cancel(): string
    {
        $transfer = $this->find('SELECT * FROM transfers WHERE id = ?');
        Db::run("UPDATE transfers SET status = 'cancelled' WHERE id = ? AND status = 'pending'", [$transfer['id']]);
        Audit::log('transfers.cancel', (int) $transfer['id']);
        return $this->redirect('transfers', [], 'Transfer cancelled.');
    }

    private function notActive(array $patient): string
    {
        return $this->redirect('patients.show', ['id' => $patient['id']], null, 'Only a patient with an open visit can be transferred.');
    }
}

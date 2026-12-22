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

final class PrescriptionController extends PatientRecordController
{
    private const FIELDS = [
        'diagnosis' => ['label' => 'Diagnosis', 'required' => true, 'max' => 255, 'wide' => true],
        'instructions' => ['label' => 'Instructions', 'type' => 'textarea', 'required' => true],
    ];
    private const MAX_ITEMS = 20;

    public function index(): string
    {
        return Listing::render([
            'title' => 'Prescriptions',
            'select' => 't.*, ' . self::PATIENT_NAME . ", CONCAT(u.first_name, ' ', u.last_name) AS prescriber",
            'from' => 'prescriptions t JOIN patients p ON p.id = t.patient_id JOIN users u ON u.id = t.prescribed_by',
            'where' => ['p.archived_at IS NULL' => []],
            'search' => [...self::PATIENT_SEARCH, 't.prescription_number', 't.diagnosis'],
            'order' => "t.status = 'pending' DESC, t.created_at DESC, t.id DESC",
            'filters' => ['status' => ['t.status', 'Status', Form::choices('pending', 'dispensed', 'cancelled')]],
            'columns' => [
                'prescription_number' => ['Prescription', 'text', static fn($r) => url('prescriptions.show', ['id' => $r['id']])],
                'patient' => self::patientColumn('prescriptions'), 'patient_number' => ['Patient number'], 'diagnosis' => ['Diagnosis'],
                'prescriber' => ['Prescribed by'], 'created_at' => ['Date', 'date'], 'status' => ['Status', 'badge'],
            ],
            'note' => can('prescriptions.write') ? 'To write a prescription, open the patient first.' : null,
        ]);
    }

    public function show(): string
    {
        $prescription = $this->find("SELECT t.*, CONCAT(u.first_name, ' ', u.last_name) AS prescriber, CONCAT(d.first_name, ' ', d.last_name) AS dispenser
            FROM prescriptions t JOIN users u ON u.id = t.prescribed_by LEFT JOIN users d ON d.id = t.dispensed_by WHERE t.id = ?");
        $patient = PatientController::patient((int) $prescription['patient_id']);
        $items = Db::all('SELECT i.*, m.name, m.quantity AS stock FROM prescription_items i JOIN medicines m ON m.id = i.medicine_id WHERE i.prescription_id = ? ORDER BY i.id', [$prescription['id']]);
        Audit::log('prescriptions.view', (int) $prescription['id']);
        return View::render('clinical/prescription', ['title' => "Prescription {$prescription['prescription_number']}"] + compact('prescription', 'patient', 'items'));
    }

    public function create(array $values = [], array $errors = [], array $items = []): string
    {
        return $this->patientForm('Write prescription', self::FIELDS, 'prescriptions.store', $this->subject(), 'prescriptions', $values, $errors, [
            'after' => View::render('clinical/prescription_items', [
                'medicines' => Db::pairs("SELECT id, CONCAT(name, ' (', quantity, ' in stock)') FROM medicines ORDER BY name"),
                'items' => $items ?: [['medicine_id' => '', 'dosage' => '', 'quantity' => '']],
                'error' => $errors['items'] ?? null,
            ], null),
        ]);
    }

    public function store(): string
    {
        $patient = $this->subject();
        [$data, $errors] = Form::validate(self::FIELDS, $_POST);
        [$items, $itemError] = $this->readItems();
        if ($itemError) {
            $errors['items'] = $itemError;
        }
        if ($errors) {
            return $this->create($_POST, $errors, $items);
        }
        $id = Db::transaction(static function () use ($data, $items, $patient): int {
            $id = Db::insert('prescriptions', $data + [
                'prescription_number' => Db::reference('prescriptions', 'prescription_number', 'RX'),
                'patient_id' => $patient['id'],
                'prescribed_by' => Auth::id(),
            ]);
            foreach ($items as $item) {
                Db::insert('prescription_items', $item + ['prescription_id' => $id]);
            }
            Audit::log('prescriptions.create', $id);
            return $id;
        });
        return $this->redirect('prescriptions.show', ['id' => $id], 'Prescription saved.');
    }

    public function cancel(): string
    {
        $id = $this->id();
        $prescription = $this->find('SELECT * FROM prescriptions WHERE id = ?');
        PatientController::patient((int) $prescription['patient_id'], true);
        $changed = Db::run("UPDATE prescriptions SET status = 'cancelled' WHERE id = ? AND status = 'pending'", [$id])->rowCount();
        if (!$changed) {
            return $this->redirect('prescriptions.show', ['id' => $id], null, 'Only a pending prescription can be cancelled.');
        }
        Audit::log('prescriptions.cancel', $id);
        return $this->redirect('prescriptions.show', ['id' => $id], 'Prescription cancelled.');
    }

    /** Hand out the medicines and take them from stock: all of them, or none. */
    public function dispense(): string
    {
        $id = $this->id();
        $prescription = $this->find('SELECT * FROM prescriptions WHERE id = ?');
        PatientController::patient((int) $prescription['patient_id'], true);
        try {
            Db::transaction(static function () use ($id): void {
                // Claiming the row first means two pharmacists cannot dispense it twice.
                $claimed = Db::run("UPDATE prescriptions SET status = 'dispensed', dispensed_by = ?, dispensed_at = NOW() WHERE id = ? AND status = 'pending'", [Auth::id(), $id]);
                if ($claimed->rowCount() !== 1) {
                    throw new \DomainException('This prescription is no longer pending.');
                }
                foreach (Db::all('SELECT i.medicine_id, i.quantity, m.name FROM prescription_items i JOIN medicines m ON m.id = i.medicine_id WHERE i.prescription_id = ? ORDER BY i.medicine_id', [$id]) as $item) {
                    $taken = Db::run('UPDATE medicines SET quantity = quantity - ? WHERE id = ? AND quantity >= ?', [$item['quantity'], $item['medicine_id'], $item['quantity']]);
                    if ($taken->rowCount() !== 1) {
                        throw new \DomainException("Not enough {$item['name']} in stock. Nothing was dispensed.");
                    }
                }
                Audit::log('prescriptions.dispense', $id);
            });
        } catch (\DomainException $e) {
            return $this->redirect('prescriptions.show', ['id' => $id], null, $e->getMessage());
        }
        return $this->redirect('prescriptions.show', ['id' => $id], 'Medicines dispensed and stock updated.');
    }

    /** @return array{0: array, 1: ?string} */
    private function readItems(): array
    {
        $column = static fn(string $k): array => is_array($_POST[$k] ?? null) ? array_values($_POST[$k]) : [];
        $columns = ['medicine_id' => $column('medicine_id'), 'dosage' => $column('dosage'), 'quantity' => $column('item_quantity')];
        $items = [];
        $error = null;
        $rows = max(array_map('count', $columns) ?: [0]);
        for ($i = 0; $i < min($rows, self::MAX_ITEMS); $i++) {
            $item = array_map(static fn($c) => is_string($c[$i] ?? null) ? trim($c[$i]) : '', $columns);
            if (implode('', $item) === '') {
                continue;
            }
            [, $wrong] = Form::validate([
                'medicine_id' => ['label' => 'Medicine', 'type' => 'int', 'min' => 1, 'required' => true],
                'dosage' => ['label' => 'Dosage', 'required' => true, 'max' => 150],
                'quantity' => ['label' => 'Quantity', 'type' => 'int', 'min' => 1, 'max' => 10000, 'required' => true],
            ], $item);
            if ($wrong || !Db::value('SELECT 1 FROM medicines WHERE id = ?', [$item['medicine_id']])) {
                $error = 'Each medicine needs a name from the list, a dosage and a whole-number quantity.';
            }
            $items[] = $item;
        }
        return [$items, $error];
    }
}

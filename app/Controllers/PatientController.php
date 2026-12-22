<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Form;
use App\Core\HttpException;
use App\Core\Listing;
use App\Core\View;

final class PatientController extends Controller
{
    private const FULL_NAME = "CONCAT(u.first_name, ' ', u.last_name)";

    private function fields(): array
    {
        return [
            'first_name' => ['label' => 'First name', 'required' => true, 'max' => 100],
            'last_name' => ['label' => 'Last name', 'required' => true, 'max' => 100],
            'date_of_birth' => ['label' => 'Date of birth', 'type' => 'date', 'required' => true, 'max' => date('Y-m-d')],
            'gender' => ['label' => 'Gender', 'type' => 'select', 'options' => Form::choices('female', 'male', 'other')],
            'phone' => ['label' => 'Phone', 'type' => 'tel', 'required' => true],
            'address' => ['label' => 'Address', 'required' => true, 'max' => 255],
            'patient_type' => ['label' => 'Patient type', 'type' => 'select', 'required' => true, 'options' => Form::choices('inpatient', 'outpatient')],
            'ailment' => ['label' => 'Ailment or reason for visit', 'required' => true, 'max' => 255],
            'blood_group' => ['label' => 'Blood group', 'type' => 'select', 'options' => array_combine($g = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], $g)],
            'allergies' => ['label' => 'Allergies', 'type' => 'textarea', 'max' => 2000, 'help' => 'Shown as a warning on the patient page and when prescribing.'],
            'emergency_name' => ['label' => 'Emergency contact name', 'max' => 150],
            'emergency_phone' => ['label' => 'Emergency contact phone', 'type' => 'tel'],
        ];
    }

    public function index(): string
    {
        $archived = can('patients.archive') && ($_GET['archived'] ?? '') === '1';
        return Listing::render([
            'title' => $archived ? 'Archived patients' : 'Patients',
            'select' => "p.*, CONCAT(p.first_name, ' ', p.last_name) AS name",
            'from' => 'patients p',
            'where' => [$archived ? 'p.archived_at IS NOT NULL' : 'p.archived_at IS NULL' => []],
            'search' => ['p.first_name', 'p.last_name', 'p.patient_number', 'p.phone', 'p.ailment'],
            'order' => 'p.last_name, p.first_name, p.id',
            'filters' => [
                'type' => ['p.patient_type', 'Type', Form::choices('inpatient', 'outpatient')],
                'status' => ['p.status', 'Status', Form::choices('active', 'discharged', 'transferred')],
            ],
            'columns' => [
                'name' => ['Patient', 'text', static fn($r) => url('patients.show', ['id' => $r['id']])],
                'patient_number' => ['Number'], 'date_of_birth' => ['Date of birth', 'date'], 'phone' => ['Phone'],
                'ailment' => ['Ailment'], 'patient_type' => ['Type', 'label'], 'status' => ['Status', 'badge'],
            ],
            'create' => can('patients.manage') ? ['Register patient', url('patients.create')] : null,
            'extra' => can('patients.archive') ? [$archived ? 'Current patients' : 'Archived', url('patients', $archived ? [] : ['archived' => 1])] : null,
        ]);
    }

    public function show(): string
    {
        $patient = self::patient($this->id());
        $id = [$patient['id']];
        $tabs = ['overview' => 'Overview'];
        foreach (['records' => 'Medical records', 'prescriptions' => 'Prescriptions', 'vitals' => 'Vitals', 'labs' => 'Laboratory', 'surgeries' => 'Surgery'] as $key => $text) {
            if (can("$key.view")) {
                $tabs[$key] = $text;
            }
        }
        $tab = $_GET['tab'] ?? 'overview';
        $tab = is_string($tab) && isset($tabs[$tab]) ? $tab : 'overview';
        $by = self::FULL_NAME . ' AS person';
        $rows = match ($tab) {
            'overview' => Db::all('SELECT * FROM visits WHERE patient_id = ? ORDER BY started_at DESC, id DESC', $id),
            'records' => Db::all("SELECT t.*, $by FROM medical_records t JOIN users u ON u.id = t.author_id WHERE t.patient_id = ? ORDER BY t.created_at DESC, t.id DESC", $id),
            'prescriptions' => Db::all("SELECT t.*, $by FROM prescriptions t JOIN users u ON u.id = t.prescribed_by WHERE t.patient_id = ? ORDER BY t.created_at DESC, t.id DESC", $id),
            'vitals' => Db::all("SELECT t.*, $by FROM vitals t JOIN users u ON u.id = t.recorded_by WHERE t.patient_id = ? ORDER BY t.recorded_at DESC, t.id DESC", $id),
            'labs' => Db::all("SELECT t.*, $by FROM lab_tests t JOIN users u ON u.id = t.requested_by WHERE t.patient_id = ? ORDER BY t.requested_at DESC, t.id DESC", $id),
            'surgeries' => Db::all("SELECT t.*, $by FROM surgeries t JOIN users u ON u.id = t.surgeon_id WHERE t.patient_id = ? ORDER BY t.scheduled_at DESC, t.id DESC", $id),
        };
        $transfers = $tab === 'overview' ? Db::all('SELECT * FROM transfers WHERE patient_id = ? ORDER BY id DESC', $id) : [];
        Audit::log('patients.view', (int) $patient['id'], $tab);
        return View::render('patients/show', ['title' => "{$patient['first_name']} {$patient['last_name']}"] + compact('patient', 'tabs', 'tab', 'rows', 'transfers'));
    }

    public function create(array $values = [], array $errors = []): string
    {
        return $this->form('Register patient', $this->fields(), url('patients.store'), url('patients'), $values, $errors, ['submit' => 'Register patient']);
    }

    public function store(): string
    {
        [$data, $errors] = Form::validate($this->fields(), $_POST);
        if ($errors) {
            return $this->create($_POST, $errors);
        }
        $id = Db::transaction(static function () use ($data): int {
            $id = Db::insert('patients', $data + ['patient_number' => Db::reference('patients', 'patient_number', 'PAT')]);
            Db::insert('visits', ['patient_id' => $id, 'visit_type' => $data['patient_type'], 'reason' => $data['ailment']]);
            Audit::log('patients.create', $id);
            return $id;
        });
        return $this->redirect('patients.show', ['id' => $id], 'Patient registered.');
    }

    public function edit(array $values = [], array $errors = []): string
    {
        $patient = self::patient($this->id(), true);
        $id = ['id' => $patient['id']];
        return $this->form('Edit patient', $this->fields(), url('patients.update', $id), url('patients.show', $id), $values ?: $patient, $errors);
    }

    public function update(): string
    {
        $id = (int) self::patient($this->id(), true)['id'];
        [$data, $errors] = Form::validate($this->fields(), $_POST);
        if ($errors) {
            return $this->edit($_POST, $errors);
        }
        Db::transaction(static function () use ($id, $data): void {
            Db::update('patients', $id, $data);
            Db::run('UPDATE visits SET visit_type = ? WHERE patient_id = ? AND ended_at IS NULL', [$data['patient_type'], $id]);
            Audit::log('patients.update', $id);
        });
        return $this->redirect('patients.show', ['id' => $id], 'Patient details updated.');
    }

    public function dischargeForm(array $errors = []): string
    {
        $patient = self::patient($this->id(), true);
        $id = ['id' => $patient['id']];
        if ($patient['status'] !== 'active') {
            return $this->redirect('patients.show', $id, null, 'This patient is not currently admitted.');
        }
        return $this->form("Discharge {$patient['first_name']} {$patient['last_name']}", [
            'notes' => ['label' => 'Discharge notes', 'type' => 'textarea', 'required' => true],
        ], url('patients.discharge.save', $id), url('patients.show', $id), $_POST, $errors, ['submit' => 'Discharge patient']);
    }

    public function discharge(): string
    {
        $id = (int) self::patient($this->id(), true)['id'];
        [$data, $errors] = Form::validate(['notes' => ['label' => 'Discharge notes', 'type' => 'textarea', 'required' => true]], $_POST);
        if ($errors) {
            return $this->dischargeForm($errors);
        }
        $done = Db::transaction(static fn(): bool => self::endVisit($id, 'discharged', $data['notes']));
        return $done
            ? $this->redirect('patients.show', ['id' => $id], 'Patient discharged.')
            : $this->redirect('patients.show', ['id' => $id], null, 'This patient is not currently admitted.');
    }

    /** Close the open visit. Run inside a transaction. False when the patient was not active. */
    public static function endVisit(int $id, string $outcome, ?string $notes): bool
    {
        if (Db::run("UPDATE patients SET status = ? WHERE id = ? AND status = 'active'", [$outcome, $id])->rowCount() !== 1) {
            return false;
        }
        Db::run('UPDATE visits SET ended_at = NOW(), outcome = ?, notes = ? WHERE patient_id = ? AND ended_at IS NULL', [$outcome, $notes, $id]);
        Db::run("UPDATE transfers SET status = 'cancelled' WHERE patient_id = ? AND status = 'pending'", [$id]);
        Audit::log("patients.$outcome", $id);
        return true;
    }

    private function readmitFields(): array
    {
        return array_intersect_key($this->fields(), ['patient_type' => 1, 'ailment' => 1]);
    }

    public function readmitForm(array $values = [], array $errors = []): string
    {
        $patient = self::patient($this->id(), true);
        $id = ['id' => $patient['id']];
        if ($patient['status'] === 'active') {
            return $this->redirect('patients.show', $id, null, 'This patient is already active.');
        }
        return $this->form("Start a new visit for {$patient['first_name']} {$patient['last_name']}", $this->readmitFields(), url('patients.readmit.save', $id), url('patients.show', $id), $values, $errors, ['submit' => 'Start visit']);
    }

    public function readmit(): string
    {
        $id = (int) self::patient($this->id(), true)['id'];
        [$data, $errors] = Form::validate($this->readmitFields(), $_POST);
        if ($errors) {
            return $this->readmitForm($_POST, $errors);
        }
        Db::transaction(static function () use ($id, $data): void {
            $changed = Db::run("UPDATE patients SET status = 'active', patient_type = ?, ailment = ? WHERE id = ? AND status <> 'active'", [$data['patient_type'], $data['ailment'], $id]);
            if ($changed->rowCount() === 1) {
                Db::insert('visits', ['patient_id' => $id, 'visit_type' => $data['patient_type'], 'reason' => $data['ailment']]);
                Audit::log('patients.readmit', $id);
            }
        });
        return $this->redirect('patients.show', ['id' => $id], 'New visit started.');
    }

    public function archive(): string
    {
        $patient = self::patient($this->id());
        if ($patient['status'] === 'active') {
            return $this->redirect('patients.show', ['id' => $patient['id']], null, 'Discharge this patient before archiving.');
        }
        Db::update('patients', (int) $patient['id'], ['archived_at' => date('Y-m-d H:i:s')]);
        Audit::log('patients.archive', (int) $patient['id']);
        return $this->redirect('patients', [], 'Patient archived. The full history is kept.');
    }

    public function restore(): string
    {
        $patient = self::patient($this->id());
        Db::update('patients', (int) $patient['id'], ['archived_at' => null]);
        Audit::log('patients.restore', (int) $patient['id']);
        return $this->redirect('patients.show', ['id' => $patient['id']], 'Patient restored.');
    }

    /** Load a patient. Archived ones are only visible to people who may archive, and never writable. */
    public static function patient(int $id, bool $forWriting = false): array
    {
        $patient = Db::one('SELECT * FROM patients WHERE id = ?', [$id]);
        if (!$patient || ($patient['archived_at'] && !can('patients.archive'))) {
            throw new HttpException(404, 'That patient does not exist.');
        }
        if ($forWriting && $patient['archived_at']) {
            throw new HttpException(409, 'This patient is archived. Restore the patient first.');
        }
        return $patient;
    }
}

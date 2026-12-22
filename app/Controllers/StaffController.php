<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Form;
use App\Core\Listing;
use App\Core\View;

final class StaffController extends Controller
{
    private function fields(): array
    {
        return [
            'first_name' => ['label' => 'First name', 'required' => true, 'max' => 100],
            'last_name' => ['label' => 'Last name', 'required' => true, 'max' => 100],
            'email' => ['label' => 'Email', 'type' => 'email', 'required' => true, 'unique' => 'users.email'],
            'phone' => ['label' => 'Phone', 'type' => 'tel'],
            'role' => ['label' => 'Role', 'type' => 'select', 'required' => true, 'options' => Form::choices('doctor', 'nurse', 'lab_technician', 'pharmacist', 'accountant', 'admin'), 'help' => 'The role decides what this person can see and do.'],
            'department_id' => ['label' => 'Department', 'type' => 'select', 'options' => static fn() => Db::pairs('SELECT id, name FROM departments ORDER BY name')],
        ];
    }

    public function index(): string
    {
        return Listing::render([
            'title' => 'Staff',
            'select' => "u.*, CONCAT(u.first_name, ' ', u.last_name) AS name, d.name AS department, IF(u.is_active, 'active', 'inactive') AS state",
            'from' => 'users u LEFT JOIN departments d ON d.id = u.department_id',
            'search' => ['u.first_name', 'u.last_name', 'u.email', 'u.staff_number', 'd.name'],
            'order' => 'u.last_name, u.first_name, u.id',
            'filters' => [
                'role' => ['u.role', 'Role', $this->fields()['role']['options']],
                'active' => ['u.is_active', 'Status', ['1' => 'Active', '0' => 'Inactive']],
            ],
            'columns' => ['name' => ['Name'], 'staff_number' => ['Number'], 'email' => ['Email'], 'role' => ['Role', 'label'], 'department' => ['Department'], 'state' => ['Status', 'badge']],
            'create' => can('staff.manage') ? ['Add staff member', url('staff.create')] : null,
            'actions' => can('staff.manage') ? static function (array $u): string {
                $id = ['id' => $u['id']];
                return '<a class="btn btn-small" href="' . e(url('staff.edit', $id)) . '">Edit</a> '
                    . '<a class="btn btn-small" href="' . e(url('vitals.staff.create', $id)) . '">Vitals</a>';
            } : null,
        ]);
    }

    public function create(array $values = [], array $errors = []): string
    {
        return $this->form('Add staff member', $this->fields(), url('staff.store'), url('staff'), $values, $errors, [
            'intro' => 'A temporary password is shown once after you save. The person chooses their own when they first sign in.',
        ]);
    }

    public function store(): string
    {
        [$data, $errors] = Form::validate($this->fields(), $_POST);
        if ($errors) {
            return $this->create($_POST, $errors);
        }
        $password = self::temporaryPassword();
        $data += ['staff_number' => Db::reference('users', 'staff_number', 'STF'), 'password_hash' => password_hash($password, PASSWORD_DEFAULT)];
        $id = Db::insert('users', $data);
        Audit::log('staff.create', $id, $data['role']);
        return $this->showPassword($data, $password);
    }

    public function edit(array $values = [], array $errors = []): string
    {
        $person = $this->person();
        $id = ['id' => $person['id']];
        $name = "{$person['first_name']} {$person['last_name']}";
        $toggle = $person['is_active'] ? 'Deactivate' : 'Activate';
        return $this->form('Edit staff member', $this->fields(), url('staff.update', $id), url('staff'), $values ?: $person, $errors, [
            'below' => (int) $person['id'] === Auth::id() ? null
                : post_button('staff.reset', $id, 'Reset password', 'btn', "Set a new temporary password for $name?") . ' '
                . post_button('staff.toggle', $id, "$toggle account", 'btn btn-danger', "$toggle the account of $name?"),
        ]);
    }

    public function update(): string
    {
        $person = $this->person();
        $id = (int) $person['id'];
        [$data, $errors] = Form::validate($this->fields(), $_POST, $id);
        // Stops the last administrator locking everyone out by accident.
        if (!$errors && $id === Auth::id() && $data['role'] !== $person['role']) {
            $errors['role'] = 'You cannot change your own role.';
        }
        if ($errors) {
            return $this->edit($_POST, $errors);
        }
        Db::update('users', $id, $data);
        Audit::log('staff.update', $id, $data['role']);
        return $this->redirect('staff', [], 'Staff member updated.');
    }

    public function toggle(): string
    {
        $person = $this->person();
        if ((int) $person['id'] === Auth::id()) {
            return $this->redirect('staff', [], null, 'You cannot deactivate your own account.');
        }
        $active = $person['is_active'] ? 0 : 1;
        Db::update('users', (int) $person['id'], ['is_active' => $active]);
        Audit::log($active ? 'staff.activate' : 'staff.deactivate', (int) $person['id']);
        return $this->redirect('staff', [], $active ? 'Account activated.' : 'Account deactivated.');
    }

    public function resetPassword(): string
    {
        $person = $this->person();
        if ((int) $person['id'] === Auth::id()) {
            return $this->redirect('profile.password');
        }
        $password = self::temporaryPassword();
        Db::transaction(static function () use ($person, $password): void {
            Db::update('users', (int) $person['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT), 'must_change_password' => 1]);
            Db::run("UPDATE password_requests SET status = 'done' WHERE user_id = ?", [$person['id']]);
            Db::run('DELETE FROM login_attempts WHERE login IN (?, ?)', [mb_strtolower($person['email']), mb_strtolower($person['staff_number'])]);
            Audit::log('staff.reset_password', (int) $person['id']);
        });
        return $this->showPassword($person, $password);
    }

    public function requests(): string
    {
        return Listing::render([
            'title' => 'Password requests',
            'select' => "r.*, CONCAT(u.first_name, ' ', u.last_name) AS name, u.email",
            'from' => 'password_requests r JOIN users u ON u.id = r.user_id',
            'search' => ['u.first_name', 'u.last_name', 'u.email'],
            'order' => "r.status = 'pending' DESC, r.id DESC",
            'columns' => ['name' => ['Name'], 'email' => ['Email'], 'requested_at' => ['Requested', 'datetime'], 'status' => ['Status', 'badge']],
            'actions' => static fn(array $r): string => $r['status'] !== 'pending' ? '' :
                post_button('staff.reset', ['id' => $r['user_id']], 'Reset password', 'btn btn-small', "Set a new temporary password for {$r['name']}? Check that they really asked for it."),
            'note' => 'Anyone can send a request from the sign-in page, so confirm with the person before you reset.',
        ]);
    }

    /** Shown in this one response only. It is never stored, logged or sent anywhere. */
    private function showPassword(array $person, string $password): string
    {
        return View::render('staff/password', ['title' => 'Temporary password', 'person' => $person, 'password' => $password]);
    }

    private static function temporaryPassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $password = '';
        for ($i = 0; $i < 14; $i++) {
            $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $password;
    }

    private function person(): array
    {
        return $this->find('SELECT * FROM users WHERE id = ?');
    }
}

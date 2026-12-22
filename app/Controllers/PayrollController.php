<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Form;
use App\Core\HttpException;
use App\Core\Listing;
use App\Core\View;

final class PayrollController extends Controller
{
    private const COLUMNS = ['period' => ['Period'], 'salary' => ['Salary', 'money'], 'status' => ['Status', 'badge'], 'paid_at' => ['Paid', 'date']];

    private function fields(int $currentUser = 0): array
    {
        return [
            'user_id' => ['label' => 'Staff member', 'type' => 'select', 'required' => true, 'options' => static fn() => Db::pairs(
                "SELECT id, CONCAT(first_name, ' ', last_name, ' (', staff_number, ')') FROM users WHERE is_active = 1 OR id = ? ORDER BY first_name, last_name", [$currentUser]
            )],
            'period' => ['label' => 'Month', 'type' => 'month', 'required' => true, 'default' => date('Y-m')],
            'salary' => ['label' => 'Salary', 'type' => 'decimal', 'min' => 1, 'required' => true],
            'description' => ['label' => 'Description', 'type' => 'textarea'],
        ];
    }

    public function index(): string
    {
        return Listing::render([
            'title' => 'Payroll',
            'select' => "t.*, CONCAT(u.first_name, ' ', u.last_name) AS name",
            'from' => 'payrolls t JOIN users u ON u.id = t.user_id',
            'search' => ['u.first_name', 'u.last_name', 'u.staff_number', 't.payroll_number', 't.period'],
            'order' => 't.period DESC, u.last_name, t.id',
            'filters' => ['status' => ['t.status', 'Status', Form::choices('pending', 'paid')]],
            'columns' => ['payroll_number' => ['Payroll', 'text', static fn($r) => url('payslips.show', ['id' => $r['id']])], 'name' => ['Staff member']] + self::COLUMNS,
            'create' => ['Add payroll', url('payroll.create')],
            'actions' => static fn(array $r): string => $r['status'] === 'paid' ? '' :
                '<a class="btn btn-small" href="' . e(url('payroll.edit', ['id' => $r['id']])) . '">Edit</a> '
                . post_button('payroll.pay', ['id' => $r['id']], 'Mark paid', 'btn btn-small', "Mark {$r['name']}'s {$r['period']} salary as paid? It cannot be edited afterwards."),
        ]);
    }

    public function mine(): string
    {
        return Listing::render([
            'title' => 'My payslips',
            'select' => 't.*', 'from' => 'payrolls t', 'where' => ['t.user_id = ?' => [Auth::id()]],
            'order' => 't.period DESC, t.id DESC',
            'columns' => ['payroll_number' => ['Payroll', 'text', static fn($r) => url('payslips.show', ['id' => $r['id']])]] + self::COLUMNS,
        ]);
    }

    public function show(): string
    {
        $payroll = $this->find("SELECT t.*, CONCAT(u.first_name, ' ', u.last_name) AS name, u.staff_number, u.email, u.role, d.name AS department
            FROM payrolls t JOIN users u ON u.id = t.user_id LEFT JOIN departments d ON d.id = u.department_id WHERE t.id = ?");
        if ((int) $payroll['user_id'] !== Auth::id() && !can('payroll.manage')) {
            throw new HttpException(404, 'That record does not exist.');
        }
        return View::render('payroll/show', ['title' => "Payslip {$payroll['payroll_number']}", 'payroll' => $payroll]);
    }

    public function create(array $values = [], array $errors = []): string
    {
        return $this->form('Add payroll', $this->fields(), url('payroll.store'), url('payroll'), $values, $errors);
    }

    public function store(): string
    {
        [$data, $errors] = $this->read($this->fields());
        if ($errors) {
            return $this->create($_POST, $errors);
        }
        $id = Db::insert('payrolls', $data + ['payroll_number' => Db::reference('payrolls', 'payroll_number', 'PAY')]);
        Audit::log('payroll.create', $id);
        return $this->redirect('payroll', [], 'Payroll added.');
    }

    public function edit(array $values = [], array $errors = []): string
    {
        $payroll = $this->pending();
        return $this->form("Edit {$payroll['payroll_number']}", $this->fields((int) $payroll['user_id']), url('payroll.update', ['id' => $payroll['id']]), url('payroll'), $values ?: $payroll, $errors);
    }

    public function update(): string
    {
        $payroll = $this->pending();
        [$data, $errors] = $this->read($this->fields((int) $payroll['user_id']), (int) $payroll['id']);
        if ($errors) {
            return $this->edit($_POST, $errors);
        }
        Db::update('payrolls', (int) $payroll['id'], $data);
        Audit::log('payroll.update', (int) $payroll['id']);
        return $this->redirect('payroll', [], 'Payroll updated.');
    }

    public function pay(): string
    {
        $payroll = $this->pending();
        Db::run("UPDATE payrolls SET status = 'paid', paid_at = NOW() WHERE id = ? AND status = 'pending'", [$payroll['id']]);
        Audit::log('payroll.pay', (int) $payroll['id']);
        return $this->redirect('payroll', [], 'Payroll marked as paid.');
    }

    private function pending(): array
    {
        $payroll = $this->find('SELECT * FROM payrolls WHERE id = ?');
        return $payroll['status'] === 'pending' ? $payroll : throw new HttpException(409, 'This payroll is already paid and cannot be changed.');
    }

    private function read(array $fields, int $ignoreId = 0): array
    {
        [$data, $errors] = Form::validate($fields, $_POST);
        if (!$errors && Db::value('SELECT 1 FROM payrolls WHERE user_id = ? AND period = ? AND id <> ?', [$data['user_id'], $data['period'], $ignoreId])) {
            $errors['period'] = 'This person already has a payroll for that month.';
        }
        return [$data, $errors];
    }
}

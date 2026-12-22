<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Db;
use App\Core\Form;
use App\Core\Listing;

final class ResourceController extends Controller
{
    private array $r;

    public function __construct(private string $name)
    {
        $this->r = (require Config::path('config/resources.php'))[$name];
    }

    public function index(): string
    {
        $manage = can($this->r['area'] . '.manage');
        return Listing::render([
            'title' => $this->r['title'],
            'select' => $this->r['select'],
            'from' => $this->r['from'],
            'search' => $this->r['search'],
            'order' => $this->r['order'],
            'filters' => $this->r['filters'] ?? [],
            'columns' => $this->r['columns'],
            'create' => $manage ? ["Add {$this->r['singular']}", url("$this->name.create")] : null,
            'actions' => $manage ? fn(array $row): string =>
                '<a class="btn btn-small" href="' . e(url("$this->name.edit", ['id' => $row['id']])) . '">Edit</a> '
                . post_button("$this->name.delete", ['id' => $row['id']], 'Delete', 'btn btn-small btn-danger', "Delete {$row['name']}? This cannot be undone.") : null,
        ]);
    }

    public function create(): string
    {
        return $this->show();
    }

    public function store(): string
    {
        [$data, $errors] = Form::validate($this->r['fields'], $_POST);
        if ($errors) {
            return $this->show($_POST, $errors);
        }
        if (isset($this->r['reference'])) {
            [$column, $prefix] = $this->r['reference'];
            $data[$column] = Db::reference($this->r['table'], $column, $prefix);
        }
        $id = Db::insert($this->r['table'], $data);
        Audit::log("$this->name.create", $id);
        return $this->redirect($this->name, [], ucfirst($this->r['singular']) . ' added.');
    }

    public function edit(): string
    {
        return $this->show($this->row());
    }

    public function update(): string
    {
        $id = (int) $this->row()['id'];
        [$data, $errors] = Form::validate($this->r['fields'], $_POST, $id);
        if ($errors) {
            return $this->show($_POST, $errors);
        }
        Db::update($this->r['table'], $id, $data);
        Audit::log("$this->name.update", $id);
        return $this->redirect($this->name, [], ucfirst($this->r['singular']) . ' updated.');
    }

    public function delete(): string
    {
        $row = $this->row();
        try {
            Db::run("DELETE FROM {$this->r['table']} WHERE id = ?", [$row['id']]);
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? 0) !== 1451) {
                throw $e;
            }
            return $this->redirect($this->name, [], null, "{$row['name']} is used by other records, so it cannot be deleted.");
        }
        Audit::log("$this->name.delete", (int) $row['id'], $row['name']);
        return $this->redirect($this->name, [], ucfirst($this->r['singular']) . ' deleted.');
    }

    private function row(): array
    {
        return $this->find("SELECT * FROM {$this->r['table']} WHERE id = ?");
    }

    private function show(array $values = [], array $errors = []): string
    {
        $id = $this->id();
        return $this->form(
            ($id ? 'Edit ' : 'Add ') . $this->r['singular'],
            $this->r['fields'],
            $id ? url("$this->name.update", ['id' => $id]) : url("$this->name.store"),
            url($this->name),
            $values,
            $errors
        );
    }
}

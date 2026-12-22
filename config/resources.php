<?php
declare(strict_types=1);

use App\Core\Db;
use App\Core\Form;

// Tables that only need list / add / edit / delete. 'area' is the permission prefix.
// 'reference' => [column, prefix] fills a generated number when a row is added.
$vendors = static fn() => Db::pairs('SELECT id, name FROM vendors ORDER BY name');
$departments = static fn() => Db::pairs('SELECT id, name FROM departments ORDER BY name');
$categories = static fn() => Db::pairs('SELECT id, name FROM medicine_categories ORDER BY name');
$description = ['label' => 'Description', 'type' => 'textarea'];

return [
    'medicines' => [
        'area' => 'pharmacy', 'title' => 'Medicines', 'singular' => 'medicine', 'table' => 'medicines',
        'select' => "t.*, c.name AS category, v.name AS vendor, IF(t.quantity <= t.reorder_level, 'low_stock', 'in_stock') AS stock",
        'from' => 'medicines t JOIN medicine_categories c ON c.id = t.category_id LEFT JOIN vendors v ON v.id = t.vendor_id',
        'search' => ['t.name', 't.barcode', 'c.name', 'v.name'], 'order' => 't.name, t.id',
        'filters' => ['stock' => ["IF(t.quantity <= t.reorder_level, 'low_stock', 'in_stock')", 'Stock', ['low_stock' => 'Low stock', 'in_stock' => 'In stock']]],
        'columns' => ['name' => ['Name'], 'barcode' => ['Barcode'], 'category' => ['Category'], 'vendor' => ['Vendor'], 'quantity' => ['Quantity', 'number'], 'stock' => ['Stock', 'badge']],
        'fields' => [
            'name' => ['label' => 'Name', 'required' => true],
            'barcode' => ['label' => 'Barcode', 'required' => true, 'max' => 50, 'unique' => 'medicines.barcode'],
            'category_id' => ['label' => 'Category', 'type' => 'select', 'required' => true, 'options' => $categories],
            'vendor_id' => ['label' => 'Vendor', 'type' => 'select', 'options' => $vendors],
            'quantity' => ['label' => 'Quantity in stock', 'type' => 'int', 'required' => true],
            'reorder_level' => ['label' => 'Reorder level', 'type' => 'int', 'required' => true, 'default' => 10, 'help' => 'Shown as low stock at or below this number.'],
            'description' => $description,
        ],
    ],
    'categories' => [
        'area' => 'pharmacy', 'title' => 'Medicine categories', 'singular' => 'category', 'table' => 'medicine_categories',
        'select' => 't.*, (SELECT COUNT(*) FROM medicines m WHERE m.category_id = t.id) AS medicines',
        'from' => 'medicine_categories t', 'search' => ['t.name', 't.description'], 'order' => 't.name',
        'columns' => ['name' => ['Name'], 'medicines' => ['Medicines', 'number'], 'description' => ['Description', 'excerpt']],
        'fields' => [
            'name' => ['label' => 'Name', 'required' => true, 'max' => 150, 'unique' => 'medicine_categories.name'],
            'description' => $description,
        ],
    ],
    'equipment' => [
        'area' => 'equipment', 'title' => 'Equipment', 'singular' => 'equipment item', 'table' => 'equipment',
        'select' => 't.*, d.name AS department, v.name AS vendor',
        'from' => 'equipment t LEFT JOIN departments d ON d.id = t.department_id LEFT JOIN vendors v ON v.id = t.vendor_id',
        'search' => ['t.name', 't.code', 'd.name', 'v.name'], 'order' => 't.name, t.id',
        'filters' => ['status' => ['t.status', 'Status', Form::choices('functioning', 'maintenance', 'faulty')]],
        'columns' => ['name' => ['Name'], 'code' => ['Code'], 'department' => ['Department'], 'vendor' => ['Vendor'], 'quantity' => ['Quantity', 'number'], 'status' => ['Status', 'badge']],
        'fields' => [
            'name' => ['label' => 'Name', 'required' => true],
            'code' => ['label' => 'Code', 'required' => true, 'max' => 50, 'unique' => 'equipment.code'],
            'department_id' => ['label' => 'Department', 'type' => 'select', 'options' => $departments],
            'vendor_id' => ['label' => 'Vendor', 'type' => 'select', 'options' => $vendors],
            'quantity' => ['label' => 'Quantity', 'type' => 'int', 'required' => true, 'default' => 1],
            'status' => ['label' => 'Status', 'type' => 'select', 'required' => true, 'default' => 'functioning', 'options' => Form::choices('functioning', 'maintenance', 'faulty')],
            'description' => $description,
        ],
    ],
    'vendors' => [
        'area' => 'vendors', 'title' => 'Vendors', 'singular' => 'vendor', 'table' => 'vendors',
        'reference' => ['vendor_number', 'VEN'],
        'select' => 't.*', 'from' => 'vendors t', 'search' => ['t.name', 't.vendor_number', 't.email', 't.phone'], 'order' => 't.name',
        'columns' => ['name' => ['Name'], 'vendor_number' => ['Number'], 'email' => ['Email'], 'phone' => ['Phone'], 'address' => ['Address']],
        'fields' => [
            'name' => ['label' => 'Name', 'required' => true, 'unique' => 'vendors.name'],
            'email' => ['label' => 'Email', 'type' => 'email'],
            'phone' => ['label' => 'Phone', 'type' => 'tel'],
            'address' => ['label' => 'Address', 'max' => 255],
            'description' => $description,
        ],
    ],
    'accounts' => [
        'area' => 'accounts', 'title' => 'Accounts', 'singular' => 'account', 'table' => 'accounts',
        'select' => 't.*', 'from' => 'accounts t', 'search' => ['t.name', 't.account_number'], 'order' => 't.created_at DESC, t.id DESC',
        'filters' => ['type' => ['t.type', 'Type', Form::choices('payable', 'receivable')]],
        'columns' => ['name' => ['Name'], 'account_number' => ['Account number'], 'type' => ['Type', 'badge'], 'amount' => ['Amount', 'money'], 'created_at' => ['Added', 'date']],
        'fields' => [
            'name' => ['label' => 'Name', 'required' => true],
            'account_number' => ['label' => 'Account number', 'required' => true, 'max' => 30, 'unique' => 'accounts.account_number'],
            'type' => ['label' => 'Type', 'type' => 'select', 'required' => true, 'options' => Form::choices('payable', 'receivable')],
            'amount' => ['label' => 'Amount', 'type' => 'decimal', 'required' => true],
            'description' => $description,
        ],
    ],
    'departments' => [
        'area' => 'departments', 'title' => 'Departments', 'singular' => 'department', 'table' => 'departments',
        'select' => 't.*, (SELECT COUNT(*) FROM users u WHERE u.department_id = t.id) AS staff',
        'from' => 'departments t', 'search' => ['t.name'], 'order' => 't.name',
        'columns' => ['name' => ['Name'], 'staff' => ['Staff', 'number'], 'description' => ['Description', 'excerpt']],
        'fields' => [
            'name' => ['label' => 'Name', 'required' => true, 'max' => 100, 'unique' => 'departments.name'],
            'description' => $description,
        ],
    ],
];

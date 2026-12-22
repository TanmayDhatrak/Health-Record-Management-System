<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Listing;

final class AuditController extends Controller
{
    public function index(): string
    {
        return Listing::render([
            'title' => 'Audit log',
            'select' => "a.*, COALESCE(CONCAT(u.first_name, ' ', u.last_name), 'Unknown') AS person",
            'from' => 'audit_logs a LEFT JOIN users u ON u.id = a.user_id',
            'search' => ['a.action', 'a.details', 'a.ip', 'u.first_name', 'u.last_name'],
            'order' => 'a.id DESC',
            'columns' => ['created_at' => ['When', 'datetime'], 'person' => ['Who'], 'action' => ['Action'], 'entity_id' => ['Record id', 'number'], 'details' => ['Details'], 'ip' => ['IP address']],
        ]);
    }
}

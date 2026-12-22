<?php
declare(strict_types=1);

namespace App\Core;

/** Who did what, and when. Details must never hold clinical text or passwords. */
final class Audit
{
    public static function log(string $action, ?int $entityId = null, ?string $details = null, ?int $userId = null): void
    {
        Db::insert('audit_logs', [
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'entity_id' => $entityId,
            'details' => $details === null ? null : mb_substr($details, 0, 255),
            'ip' => Auth::ip(),
        ]);
    }
}

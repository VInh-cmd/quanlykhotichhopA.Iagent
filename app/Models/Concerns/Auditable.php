<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Gắn vào Model để tự ghi audit_logs khi created / updated / deleted.
 * Dùng: use \App\Models\Concerns\Auditable; trong class Model.
 */
trait Auditable
{
    /** Các cột không ghi vào log. */
    protected static array $auditExcept = ['password', 'remember_token', 'updated_at', 'created_at'];

    public static function bootAuditable(): void
    {
        static::created(fn (Model $m) => static::writeAudit($m, 'created', null, $m->getAttributes()));

        static::updated(function (Model $m) {
            $changes = $m->getChanges();
            if (empty(array_diff_key($changes, array_flip(static::$auditExcept)))) {
                return;
            }
            $old = array_intersect_key($m->getOriginal(), $changes);
            static::writeAudit($m, 'updated', $old, $changes);
        });

        static::deleted(fn (Model $m) => static::writeAudit($m, 'deleted', $m->getAttributes(), null));
    }

    protected static function writeAudit(Model $m, string $event, ?array $old, ?array $new): void
    {
        $clean = fn (?array $v) => $v === null ? null : array_diff_key($v, array_flip(static::$auditExcept));

        AuditLog::create([
            'user_id' => auth()->id(),
            'event' => $event,
            'target_table' => $m->getTable(),
            'target_id' => $m->getKey(),
            'old_values' => $clean($old),
            'new_values' => $clean($new),
        ]);
    }
}

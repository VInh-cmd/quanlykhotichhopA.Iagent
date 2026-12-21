<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ApprovalRequest extends Model
{
    use Auditable;

    protected $fillable = [
        'workflow_id',
        'requester_id',
        'reference_type',
        'reference_id',
        'current_step',
        'current_approver_id',
        'status',
    ];

    public function workflow()
    {
        return $this->belongsTo(Workflow::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /** Người đang được chỉ định duyệt ở bước quản lý trực tiếp (null nếu bước theo vai trò). */
    public function currentApprover()
    {
        return $this->belongsTo(User::class, 'current_approver_id');
    }

    public function histories()
    {
        return $this->hasMany(ApprovalHistory::class, 'request_id')->orderBy('acted_at');
    }
}

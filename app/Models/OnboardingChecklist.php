<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class OnboardingChecklist extends Model
{
    use Auditable;

    protected $fillable = [
        'employee_id',
        'task_name',
        'assigned_role_slug',
        'status',
        'due_date',
        'notes',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Workflow extends Model
{
    use Auditable;

    protected $fillable = ['name', 'type', 'is_active', 'config_json'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config_json' => 'array',
        ];
    }

    public function steps()
    {
        return $this->hasMany(WorkflowStep::class)->orderBy('step_order');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    use Auditable;

    protected $fillable = ['user_id', 'year', 'total_days', 'used_days'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

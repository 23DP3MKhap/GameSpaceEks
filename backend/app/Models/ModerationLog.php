<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModerationLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['admin_id', 'action_type', 'target_type', 'target_id'];
}

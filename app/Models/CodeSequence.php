<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CodeSequence extends Model
{
    protected $fillable = ['entity', 'pattern', 'padding', 'start_number', 'reset_period', 'current_period', 'last_number'];
}

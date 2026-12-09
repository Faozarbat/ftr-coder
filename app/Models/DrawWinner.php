<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrawWinner extends Model
{
    protected $table = 'draw_winners';
    protected $guarded = [];

    protected $casts = [
        'voided_at'  => 'datetime',
        'claimed_at' => 'datetime',
    ];
}

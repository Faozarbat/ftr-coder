<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrNatalDevice extends Model
{
    protected $table = 'qr_natal_devices';
    protected $guarded = [];
    public $incrementing = false;
    protected $keyType = 'string';
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdempotencyKey extends Model
{
    protected $fillable = [
        'company_id',
        'operation',
        'idempotency_key',
        'resource_type',
        'resource_id',
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MilkSale extends Model
{
    protected $guarded = [];

    protected $casts = [
        'sold_date' => 'date',
        'litres'    => 'decimal:2',
    ];
}
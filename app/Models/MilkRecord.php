<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MilkRecord extends Model
{
    protected $guarded = [];

    protected $casts = [
        'record_date' => 'date',
        'litres'      => 'decimal:2',
    ];

    public function animal() { return $this->belongsTo(Animal::class); }
}
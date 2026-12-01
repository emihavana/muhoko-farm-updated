<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lactation extends Model
{
    protected $guarded = [];

    protected $casts = [
        'start_date'           => 'date',
        'end_date'             => 'date',
        'total_production'     => 'decimal:2',
        'avg_daily_production' => 'decimal:2',
    ];

    public function animal() { return $this->belongsTo(Animal::class); }
}
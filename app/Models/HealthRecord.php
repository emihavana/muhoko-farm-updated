<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HealthRecord extends Model
{
    protected $guarded = [];

    protected $casts = [
        'visit_date' => 'date',
    ];

    public function animal() { return $this->belongsTo(Animal::class); }
}
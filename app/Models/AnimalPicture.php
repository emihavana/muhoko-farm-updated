<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnimalPicture extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_primary' => 'boolean',
    ];

    public function animal() { return $this->belongsTo(Animal::class); }
}
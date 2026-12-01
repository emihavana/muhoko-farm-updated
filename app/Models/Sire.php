<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sire extends Model
{
    protected $guarded = [];

    protected $casts = [
        'pedigree_percent' => 'decimal:2',
        'sample_flag' => 'boolean',
    ];

    public function offspring()
    {
        return $this->hasMany(Animal::class, 'sire_id');
    }
}

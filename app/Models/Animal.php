<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Animal extends Model
{
    protected $guarded = [];

    protected $casts = [
        'dob'                   => 'date',
        'last_calving'          => 'date',
        'dry_start_date'        => 'date',
        'expected_calving_date' => 'date',
        'pedigree_percent'      => 'decimal:2',
    ];

    public function dam()  { return $this->belongsTo(Animal::class, 'dam_id'); }
    public function sire() { return $this->belongsTo(Sire::class, 'sire_id'); }

    public function milkRecords()   { return $this->hasMany(MilkRecord::class); }
    public function healthRecords() { return $this->hasMany(HealthRecord::class); }
    public function lactations()    { return $this->hasMany(Lactation::class); }
    public function pictures()      { return $this->hasMany(AnimalPicture::class); }
    public function primaryPicture(){ return $this->hasOne(AnimalPicture::class)->where('is_primary', true); }

    // One scope per sidebar page
    public function scopeActive($q)    { return $q->where('status', '!=', 'Sold'); }
    public function scopeStatus($q, ?string $s) { return $s ? $q->where('status', $s) : $q; }
    public function scopeCalves($q)    { return $q->where('status', 'Calf'); }
    public function scopeHeifers($q)   { return $q->where('status', 'Heifer'); }
    public function scopeLactating($q) { return $q->where('status', 'Lactating'); }
    public function scopeDry($q)       { return $q->where('status', 'Dry'); }
    public function scopePregnant($q)  { return $q->whereNotNull('expected_calving_date'); }
}
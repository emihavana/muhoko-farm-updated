<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'date'      => 'date',
        'amount'    => 'decimal:2',
        'units'     => 'decimal:2',
        'unit_cost' => 'decimal:2',
    ];

    public function category() { return $this->belongsTo(Category::class); }
    public function user()     { return $this->belongsTo(User::class); }

    // Reusable scopes for finance reporting
    public function scopeExpenses($q) { return $q->where('type', 'Expense'); }
    public function scopeSales($q)    { return $q->where('type', 'Sales'); }
    public function scopeFunding($q)  { return $q->where('type', 'Money In'); }
    public function scopeBetween($q, $from, $to) {
        return $q->whereBetween('date', [$from, $to]);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $table = 'Sales_T';
    protected $primaryKey = 'sales_id';
    public $timestamps = false;

    protected $fillable = [
        'employee_id',
        'sales_date',
        'total_amount',
        'payment_method',
    ];

    protected $casts = [
        'sales_date' => 'datetime',
        'total_amount' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(SaleDetail::class, 'sales_id', 'sales_id');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stock extends Model
{
    protected $table = 'Stock_Purchase_T';
    protected $primaryKey = 'stock_purchase_id';
    public $timestamps = false;

    protected $fillable = [
        'employee_id',
        'supplier_id',
        'order_date',
        'total_cost',
    ];

    protected $casts = [
        'order_date' => 'date',
        'total_cost' => 'decimal:2',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id', 'employee_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(StockDetail::class, 'stock_purchase_id', 'stock_purchase_id');
    }
}
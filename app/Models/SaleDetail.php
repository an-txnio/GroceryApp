<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleDetail extends Model
{
    protected $table = 'Sales_Detail_T';
    protected $primaryKey = 'sales_detail_id';
    public $timestamps = false;

    protected $fillable = [
        'sales_id',
        'product_id',
        'quantity_sold',
        'unit_price_sold',
        'subtotal_price',
    ];

    protected $casts = [
        'quantity_sold' => 'integer',
        'unit_price_sold' => 'decimal:2',
        'subtotal_price' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sales_id', 'sales_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
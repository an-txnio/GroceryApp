<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockDetail extends Model
{
    protected $table = 'Stock_Purchase_Detail_T';
    protected $primaryKey = 'stock_purchase_detail_id';
    public $timestamps = false;

    protected $fillable = [
        'stock_purchase_id',
        'product_id',
        'unit_cost',
        'delivery_date',
        'quantity_received',
    ];

    protected $casts = [
        'unit_cost' => 'decimal:2',
        'delivery_date' => 'date',
        'quantity_received' => 'integer',
    ];

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class, 'stock_purchase_id', 'stock_purchase_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
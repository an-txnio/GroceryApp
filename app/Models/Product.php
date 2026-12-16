<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $table = 'Product_T';
    protected $primaryKey = 'product_id';
    public $timestamps = false;

    protected $fillable = [
        'product_name',
        'category',
        'markup_perc',
        'unit_price',
        'total_quantity',
        'is_active',
    ];

    protected $casts = [
        'markup_perc'    => 'decimal:2',
        'unit_price'     => 'decimal:2',
        'total_quantity' => 'integer',
        'is_active'      => 'boolean',
    ];

    public function saleDetails(): HasMany
    {
        return $this->hasMany(SaleDetail::class, 'product_id', 'product_id');
    }

    public function stockDetails(): HasMany
    {
        return $this->hasMany(StockDetail::class, 'product_id', 'product_id');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pos extends Model
{
    public const PAYMENT_METHODS = ['CASH', 'GCASH', 'MAYA'];

    public static function pricedProductsQuery()
    {
        $latestCostSub = DB::table('Stock_Purchase_Detail_T as spd')
            ->join(
                DB::raw('(SELECT product_id, MAX(stock_purchase_detail_id) AS max_detail_id
                          FROM Stock_Purchase_Detail_T
                          GROUP BY product_id) latest_spd'),
                function ($join) {
                    $join->on('spd.product_id', '=', 'latest_spd.product_id')
                        ->on('spd.stock_purchase_detail_id', '=', 'latest_spd.max_detail_id');
                }
            )
            ->select('spd.product_id', 'spd.unit_cost');

        return Product::query()
            ->from('Product_T as p')
            ->leftJoinSub($latestCostSub, 'lc', function ($join) {
                $join->on('p.product_id', '=', 'lc.product_id');
            })
            ->where('p.is_active', 1)
            ->select(
                'p.*',
                DB::raw('lc.unit_cost AS latest_purchase_unit_cost'),
                DB::raw('CASE
                    WHEN lc.unit_cost IS NOT NULL THEN ROUND(lc.unit_cost * p.markup_perc, 2)
                    ELSE ROUND(p.unit_price, 2)
                END AS unit_price')
            );
    }

    public static function cashiers()
    {
        return Employee::where('is_active', 1)
            ->whereRaw("UPPER(TRIM(role)) = 'CASHIER'")
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    public static function availableProducts(string $search = '')
    {
        return self::pricedProductsQuery()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('p.product_name', 'like', "%{$search}%")
                        ->orWhere('p.category', 'like', "%{$search}%");
                });
            })
            ->orderBy('p.product_name')
            ->orderBy('p.product_id')
            ->get();
    }

    public static function cartSummary(array $cart): array
    {
        if (empty($cart)) {
            return [
                'lines' => [],
                'total' => 0.00,
            ];
        }

        $products = self::pricedProductsQuery()
            ->whereIn('p.product_id', array_keys($cart))
            ->get()
            ->keyBy('product_id');

        $lines = [];
        $total = 0.00;

        foreach ($cart as $productId => $quantity) {
            $product = $products->get((int) $productId);
            if (! $product) {
                continue;
            }

            $qty      = (int) $quantity;
            $subtotal = round(((float) $product->unit_price) * $qty, 2);
            $total    = round($total + $subtotal, 2);

            $lines[] = [
                'product'  => $product,
                'quantity' => $qty,
                'subtotal' => $subtotal,
            ];
        }

        return [
            'lines' => $lines,
            'total' => $total,
        ];
    }

    /**
     * Record a complete POS receipt using SP_AddSaleRecord.
     * SP_AddSaleRecord manages its own transaction and TR_SalesDetail_After_Insert
     * deducts stock once per detail insert.
     */
    public static function checkout(int $employeeId, string $paymentMethod, array $items): object
    {
        // Consolidate duplicate product IDs before calling SP_AddSaleRecord
        $consolidated = [];
        foreach ($items as $item) {
            $pid = (int) $item['product_id'];
            $qty = (int) $item['quantity'];
            if ($qty > 0) {
                $consolidated[$pid] = ($consolidated[$pid] ?? 0) + $qty;
            }
        }

        DB::statement('SET @p_sales_id = NULL');

        foreach ($consolidated as $productId => $quantitySold) {
            DB::statement('CALL SP_AddSaleRecord(@p_sales_id, ?, ?, ?, ?)', [
                $employeeId,
                strtoupper(trim($paymentMethod)),
                $productId,
                $quantitySold,
            ]);
        }

        $row = DB::selectOne('SELECT @p_sales_id AS sales_id');
        $salesId = (int) ($row->sales_id ?? 0);

        $sale = DB::table('Sales_T')
            ->where('sales_id', $salesId)
            ->first();

        return $sale ?: (object) [
            'sales_id'     => $salesId,
            'total_amount' => 0.00,
        ];
    }
}
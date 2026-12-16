<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pos extends Model
{
    public const PAYMENT_METHODS = ['CASH', 'GCASH', 'MAYA'];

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
        return Product::where('is_active', 1)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('product_name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->orderBy('product_name')
            ->orderBy('product_id')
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

        $products = Product::where('is_active', 1)
            ->whereIn('product_id', array_keys($cart))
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
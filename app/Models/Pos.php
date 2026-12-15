<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Pos
{
    public const PAYMENT_METHODS = ['Cash', 'GCash', 'Maya', 'Credit/Debit Card'];

    // Cashier dropdown: active employees only
    public static function cashiers()
    {
        return Employee::where('is_active', true)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    // Product selector: active products in stock, with optional search
    public static function availableProducts(?string $search = null)
    {
        return Product::where('is_active', true)
            ->where('total_quantity', '>', 0)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('product_name', 'like', "%{$search}%")
                      ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->orderBy('product_name')
            ->get(['product_id', 'product_name', 'category', 'unit_price', 'total_quantity']);
    }

    // Turns the session cart [product_id => quantity] into display lines + total
    public static function cartSummary(array $cart): array
    {
        $products = Product::whereIn('product_id', array_keys($cart))
            ->get()
            ->keyBy('product_id');

        $lines = [];
        $total = 0;

        foreach ($cart as $productId => $quantity) {
            if (! isset($products[$productId])) {
                continue;
            }

            $product  = $products[$productId];
            $subtotal = round($product->unit_price * $quantity, 2);
            $total   += $subtotal;

            $lines[] = [
                'product'  => $product,
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ];
        }

        return ['lines' => $lines, 'total' => round($total, 2)];
    }

    public static function checkout(int $employeeId, string $paymentMethod, array $items): Sale
    {
        // Merge duplicate product lines
        $lines = [];
        foreach ($items as $item) {
            $id = (int) $item['product_id'];
            $lines[$id] = ($lines[$id] ?? 0) + (int) $item['quantity'];
        }

        return DB::transaction(function () use ($employeeId, $paymentMethod, $lines) {
            // Lock rows so two cashiers can't oversell the same stock
            $products = Product::whereIn('product_id', array_keys($lines))
                ->lockForUpdate()
                ->get()
                ->keyBy('product_id');

            $total   = 0;
            $details = [];

            foreach ($lines as $productId => $qty) {
                $product = $products[$productId];

                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->product_name} is inactive and can't be sold.",
                    ]);
                }
                if ($qty > $product->total_quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Not enough stock for {$product->product_name}. Available: {$product->total_quantity}.",
                    ]);
                }

                // Price always comes from the database, never from the browser
                $price    = (float) $product->unit_price;
                $subtotal = round($price * $qty, 2);
                $total   += $subtotal;

                $details[] = [
                    'product_id'      => $productId,
                    'quantity_sold'   => $qty,
                    'unit_price_sold' => $price,
                    'subtotal_price'  => $subtotal,
                ];
            }

            $sale = Sale::create([
                'employee_id'    => $employeeId,
                'sales_date'     => now(),
                'total_amount'   => round($total, 2),
                'payment_method' => $paymentMethod,
            ]);

            foreach ($details as $detail) {
                SaleDetail::create($detail + ['sales_id' => $sale->sales_id]);

                Product::where('product_id', $detail['product_id'])
                    ->decrement('total_quantity', $detail['quantity_sold']);
            }

            return $sale;
        });
    }
}
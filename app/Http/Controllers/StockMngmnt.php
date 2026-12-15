<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockMngmnt extends Controller
{
    /**
     * Display purchase orders (4.2) and dropdown options for receiving deliveries (4.1).
     */
    public function index(): View
    {
        $purchaseOrders = Stock::query()
            ->with([
                'supplier:supplier_id,supplier_name',
                'employee:employee_id,first_name,middle_name,last_name',
                'details.product:product_id,product_name,category,unit_price',
            ])
            ->orderByDesc('order_date')
            ->orderByDesc('stock_purchase_id')
            ->get();

        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('supplier_name')
            ->get(['supplier_id', 'supplier_name']);

        $employees = Employee::query()
            ->where('is_active', true)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['employee_id', 'first_name', 'middle_name', 'last_name', 'role']);

        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('product_name')
            ->get(['product_id', 'product_name', 'category', 'unit_price']);

        return view('stock.index', compact(
            'purchaseOrders',
            'suppliers',
            'employees',
            'products'
        ));
    }

    /**
     * Handle 4.1 Receive Delivery Form Modal submission.
     */
    public function storeDelivery(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id'       => ['required', 'integer', 'exists:Supplier_T,supplier_id'],
            'employee_id'       => ['required', 'integer', 'exists:Employee_T,employee_id'],
            'order_date'        => ['nullable', 'date'],
            'product_id'        => ['required', 'integer', 'exists:Product_T,product_id'],
            'unit_cost'         => ['required', 'numeric', 'gt:0'],
            'delivery_date'     => ['required', 'date'],
            'expiration_date'   => ['nullable', 'date', 'after_or_equal:delivery_date'],
            'quantity_received' => ['required', 'integer', 'gt:0'],
        ]);

        DB::transaction(function () use ($validated) {
            $quantityReceived = (int) $validated['quantity_received'];
            $unitCost = (float) $validated['unit_cost'];
            $lineSubtotal = round($unitCost * $quantityReceived, 2);

            $stock = Stock::create([
                'employee_id' => $validated['employee_id'],
                'supplier_id' => $validated['supplier_id'],
                'order_date'  => $validated['order_date'] ?? $validated['delivery_date'],
                'total_cost'  => $lineSubtotal,
            ]);

            $stock->details()->create([
                'product_id'        => $validated['product_id'],
                'unit_cost'         => $unitCost,
                'delivery_date'     => $validated['delivery_date'],
                'quantity_received' => $quantityReceived,
            ]);

            Product::where('product_id', $validated['product_id'])
                ->increment('total_quantity', $quantityReceived);
        });

        return redirect()
            ->route('stock.index')
            ->with('success', 'Delivery recorded and purchase order created.');
    }
}
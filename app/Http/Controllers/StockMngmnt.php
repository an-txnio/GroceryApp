<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StockMngmnt extends Controller
{
    /**
     * Display purchase orders and dropdown options for receiving deliveries.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $cleanPoId = ltrim($search, '#');

        $purchaseOrders = Stock::query()
            ->with([
                'supplier:supplier_id,supplier_name',
                'employee:employee_id,first_name,middle_name,last_name',
                'details.product:product_id,product_name,category,unit_price',
            ])
            ->when($search !== '', function ($query) use ($search, $cleanPoId) {
                $query->where(function ($q) use ($search, $cleanPoId) {
                    $q->where('stock_purchase_id', 'LIKE', "%{$cleanPoId}%")
                        ->orWhere('order_date', 'LIKE', "%{$search}%")
                        ->orWhereHas('supplier', function ($sq) use ($search) {
                            $sq->where('supplier_name', 'LIKE', "%{$search}%");
                        })
                        ->orWhereHas('employee', function ($eq) use ($search) {
                            $eq->where('first_name', 'LIKE', "%{$search}%")
                                ->orWhere('middle_name', 'LIKE', "%{$search}%")
                                ->orWhere('last_name', 'LIKE', "%{$search}%");
                        })
                        ->orWhereHas('details.product', function ($pq) use ($search) {
                            $pq->where('product_name', 'LIKE', "%{$search}%")
                                ->orWhere('category', 'LIKE', "%{$search}%");
                        });
                });
            })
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
            'products',
            'search'
        ));
    }

    /**
     * Handle Receive Delivery Form Modal submission via SP_AddStockPurchase.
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

        try {
            DB::statement('CALL SP_AddStockPurchase(?, ?, ?, ?, ?, ?)', [
                (int) $validated['employee_id'],
                (int) $validated['supplier_id'],
                (int) $validated['product_id'],
                (float) $validated['unit_cost'],
                $validated['delivery_date'],
                (int) $validated['quantity_received'],
            ]);
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';

            return back()
                ->withInput()
                ->with('error', "SP_AddStockPurchase / Stock Trigger blocked delivery: {$sqlError}");
        }

        return redirect()
            ->route('stock.index')
            ->with('success', 'Delivery recorded and purchase order created via SP_AddStockPurchase.');
    }
}
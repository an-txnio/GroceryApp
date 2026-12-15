<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesMngmnt extends Controller
{
    public function index(Request $request)
    {
        // ==========================================
        // 1. SALES LOG FILTERS (ViewSale)
        // ==========================================
        $search = $request->input('search');
        $paymentMethod = $request->input('payment_method');
        $logDateFrom = $request->input('log_date_from');
        $logDateTo = $request->input('log_date_to');

        $salesLogs = DB::table('ViewSales')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('sales_id', 'LIKE', "%{$search}%")
                      ->orWhere('product_name', 'LIKE', "%{$search}%")
                      ->orWhere('cashier_name', 'LIKE', "%{$search}%")
                      ->orWhere('category', 'LIKE', "%{$search}%");
                });
            })
            ->when($paymentMethod, function ($query, $paymentMethod) {
                $query->where('payment_method', $paymentMethod);
            })
            ->when($logDateFrom, function ($query, $logDateFrom) {
                $query->whereDate('sales_date', '>=', $logDateFrom);
            })
            ->when($logDateTo, function ($query, $logDateTo) {
                $query->whereDate('sales_date', '<=', $logDateTo);
            })
            ->orderBy('sales_date', 'desc')
            ->orderBy('sales_id', 'desc')
            ->orderBy('sales_detail_id', 'asc')
            ->get();

        // Summary KPI totals for the filtered Sales Log
        $totalRevenue = $salesLogs->sum('subtotal_price');
        $totalUnitsSold = $salesLogs->sum('quantity_sold');
        $totalReceipts = $salesLogs->pluck('sales_id')->unique()->count();

        // ==========================================
        // 2. SALES REPORT FILTERS (Aggregated ViewSale)
        // ==========================================
        $reportEmployeeId = $request->input('report_employee_id');
        $reportYear = $request->input('report_year');
        $reportMonth = $request->input('report_month');
        $reportDateFrom = $request->input('report_date_from');
        $reportDateTo = $request->input('report_date_to');

        $salesReport = DB::table('ViewSales')
            ->select(
                'product_id',
                'product_name',
                'category',
                DB::raw('COUNT(DISTINCT sales_id) AS receipt_count'),
                DB::raw('SUM(quantity_sold) AS units_sold'),
                DB::raw('SUM(subtotal_price) AS total_sales')
            )
            ->when($reportEmployeeId, function ($query, $reportEmployeeId) {
                $query->where('employee_id', $reportEmployeeId);
            })
            ->when($reportYear, function ($query, $reportYear) {
                $query->whereYear('sales_date', $reportYear);
            })
            ->when($reportMonth, function ($query, $reportMonth) {
                $query->whereMonth('sales_date', $reportMonth);
            })
            ->when($reportDateFrom, function ($query, $reportDateFrom) {
                $query->whereDate('sales_date', '>=', $reportDateFrom);
            })
            ->when($reportDateTo, function ($query, $reportDateTo) {
                $query->whereDate('sales_date', '<=', $reportDateTo);
            })
            ->groupBy('product_id', 'product_name', 'category')
            ->orderByDesc('total_sales')
            ->get();

        // Dropdown data for filters & Record Sale modal
        $employees = Employee::where('is_active', true)
            ->orderBy('first_name')
            ->get();

        $products = Product::where('is_active', true)
            ->orderBy('product_name')
            ->get();

        return view('sales.index', compact(
            'salesLogs',
            'totalRevenue',
            'totalUnitsSold',
            'totalReceipts',
            'salesReport',
            'employees',
            'products',
            'search',
            'paymentMethod',
            'logDateFrom',
            'logDateTo',
            'reportEmployeeId',
            'reportYear',
            'reportMonth',
            'reportDateFrom',
            'reportDateTo'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'employee_id'    => 'required|integer',
            'payment_method' => 'required|string|max:30',
            'items'          => 'required|array|min:1',
            'items.*.product_id'    => 'required|integer',
            'items.*.quantity_sold' => 'required|integer|min:1',
        ]);

        try {
            $newSaleId = DB::transaction(function () use ($request) {
                // Initialize session variable @sale_id = NULL for a new receipt
                DB::statement('SET @sale_id = NULL');

                foreach ($request->items as $item) {
                    DB::statement('CALL AddSaleRecord(@sale_id, ?, ?, ?, ?)', [
                        $request->employee_id,
                        $request->payment_method,
                        $item['product_id'],
                        $item['quantity_sold'],
                    ]);
                }

                $result = DB::selectOne('SELECT @sale_id AS sales_id');
                return $result->sales_id ?? null;
            });

            return back()->with('success', "Receipt #{$newSaleId} recorded successfully via AddSaleRecord & Triggers!");
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->withInput()->with('error', "SQL Trigger Blocked Sale: {$sqlError}");
        }
    }
}
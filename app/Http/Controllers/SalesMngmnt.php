<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SalesMngmnt extends Controller
{
    public function index(Request $request)
    {
        // ==========================================
        // 1. SHARED / REPORT FILTERS (ViewSales)
        // ==========================================
        $reportEmployeeId = $request->input('report_employee_id');
        $reportYear       = $request->input('report_year');
        $reportMonth      = $request->input('report_month');
        $reportDateFrom   = $request->input('report_date_from');
        $reportDateTo     = $request->input('report_date_to');

        $receiptSearch = $request->input('receipt_search');
        $search        = $request->input('search');
        $paymentMethod = $request->input('payment_method');
        $logDateFrom   = $request->input('log_date_from');
        $logDateTo     = $request->input('log_date_to');

        // Base scope: when a month (and/or year) is selected, apply it across the full page
        $baseQuery = DB::table('ViewSales')
            ->when($reportMonth, function ($query, $reportMonth) {
                $query->whereMonth('sales_date', (int) $reportMonth);
            })
            ->when($reportYear, function ($query, $reportYear) {
                $query->whereYear('sales_date', (int) $reportYear);
            })
            ->when($reportEmployeeId, function ($query, $reportEmployeeId) {
                $query->where('employee_id', (int) $reportEmployeeId);
            });

        // ==========================================
        // 2. ITEMIZED SALES LOG (Unique Receipts, 10 per page)
        // ==========================================
        $logRowsQuery = (clone $baseQuery)
            ->when($receiptSearch, function ($query, $receiptSearch) {
                $cleanReceiptId = ltrim(trim($receiptSearch), '#');
                if ($cleanReceiptId !== '') {
                    $query->where('sales_id', 'LIKE', "%{$cleanReceiptId}%");
                }
            })
            ->when($search, function ($query, $search) {
                $term = trim($search);
                if ($term !== '') {
                    $query->where(function ($q) use ($term) {
                        $q->where('cashier_name', 'LIKE', "%{$term}%")
                          ->orWhere('product_name', 'LIKE', "%{$term}%")
                          ->orWhereRaw("DATE_FORMAT(sales_date, '%Y-%m-%d %M %D %Y %b %h:%i %p') LIKE ?", ["%{$term}%"]);
                    });
                }
            })
            ->when($paymentMethod, function ($query, $paymentMethod) {
                $query->whereRaw('UPPER(TRIM(payment_method)) = ?', [strtoupper(trim($paymentMethod))]);
            })
            ->when($logDateFrom, function ($query, $logDateFrom) {
                $query->whereDate('sales_date', '>=', $logDateFrom);
            })
            ->when($logDateTo, function ($query, $logDateTo) {
                $query->whereDate('sales_date', '<=', $logDateTo);
            });

        $allLogRows = (clone $logRowsQuery)
            ->orderBy('sales_date', 'desc')
            ->orderBy('sales_id', 'desc')
            ->orderBy('sales_detail_id', 'asc')
            ->get();

        // Deduplicate identical sales_detail_id rows if a view join ever repeats them,
        // then consolidate same-product lines within each receipt and compute exact totals.
        $groupedReceipts = $allLogRows
            ->unique(function ($row) {
                return $row->sales_detail_id ?? ($row->sales_id . '-' . $row->product_id . '-' . $row->quantity_sold . '-' . $row->unit_price_sold);
            })
            ->groupBy('sales_id')
            ->map(function ($rawItems) {
                $first = clone $rawItems->first();

                $consolidatedItems = $rawItems
                    ->groupBy('product_id')
                    ->map(function ($prodRows) {
                        $baseItem = clone $prodRows->first();
                        $totalQty = $prodRows->sum(fn ($r) => (int) $r->quantity_sold);

                        // Compute line subtotal from qty * unit_price_sold (or subtotal_price if present)
                        $lineSubtotal = round($prodRows->sum(function ($r) {
                            $qty   = (int) $r->quantity_sold;
                            $price = (float) $r->unit_price_sold;
                            return $price > 0 ? ($qty * $price) : (float) ($r->subtotal_price ?? 0);
                        }), 2);

                        $effectiveUnitPrice = $totalQty > 0
                            ? round($lineSubtotal / $totalQty, 2)
                            : (float) $baseItem->unit_price_sold;

                        $baseItem->quantity_sold  = $totalQty;
                        $baseItem->unit_price_sold = $effectiveUnitPrice;
                        $baseItem->subtotal_price  = $lineSubtotal;

                        return $baseItem;
                    })
                    ->values();

                $computedReceiptTotal = round($consolidatedItems->sum('subtotal_price'), 2);

                $first->items         = $consolidatedItems;
                $first->receipt_total = $computedReceiptTotal;
                $first->total_units   = (int) $consolidatedItems->sum('quantity_sold');

                return $first;
            })
            ->values();

        // Accurate summary KPIs derived from unique receipts in the filtered scope
        $totalReceipts  = $groupedReceipts->count();
        $totalUnitsSold = (int) $groupedReceipts->sum('total_units');
        $totalRevenue   = round((float) $groupedReceipts->sum('receipt_total'), 2);

        // Monthly revenue (for selected month if chosen, otherwise current month/year)
        $targetMonth = $reportMonth ?: now()->month;
        $targetYear  = $reportYear ?: now()->year;

        $monthlyRows = DB::table('ViewSales')
            ->whereMonth('sales_date', (int) $targetMonth)
            ->whereYear('sales_date', (int) $targetYear)
            ->when($reportEmployeeId, function ($query, $reportEmployeeId) {
                $query->where('employee_id', (int) $reportEmployeeId);
            })
            ->get()
            ->unique(function ($row) {
                return $row->sales_detail_id ?? ($row->sales_id . '-' . $row->product_id . '-' . $row->quantity_sold . '-' . $row->unit_price_sold);
            });

        $monthlyRevenue = round((float) $monthlyRows->sum(function ($r) {
            $qty   = (int) $r->quantity_sold;
            $price = (float) $r->unit_price_sold;
            return $price > 0 ? ($qty * $price) : (float) ($r->subtotal_price ?? 0);
        }), 2);

        $perPage     = 10;
        $currentPage = LengthAwarePaginator::resolveCurrentPage('log_page');
        $salesLogs   = new LengthAwarePaginator(
            $groupedReceipts->forPage($currentPage, $perPage)->values(),
            $groupedReceipts->count(),
            $perPage,
            $currentPage,
            [
                'path'     => $request->url(),
                'pageName' => 'log_page',
                'query'    => $request->query(),
            ]
        );

        // ==========================================
        // 3. PRODUCT SALES REPORT (10 per page)
        // ==========================================
        $salesReport = (clone $baseQuery)
            ->select(
                'product_id',
                'product_name',
                'category',
                DB::raw('COUNT(DISTINCT sales_id) AS receipt_count'),
                DB::raw('SUM(quantity_sold) AS units_sold'),
                DB::raw('SUM(quantity_sold * unit_price_sold) AS total_sales')
            )
            ->when($reportDateFrom, function ($query, $reportDateFrom) {
                $query->whereDate('sales_date', '>=', $reportDateFrom);
            })
            ->when($reportDateTo, function ($query, $reportDateTo) {
                $query->whereDate('sales_date', '<=', $reportDateTo);
            })
            ->groupBy('product_id', 'product_name', 'category')
            ->orderByDesc('total_sales')
            ->paginate(10, ['*'], 'report_page')
            ->withQueryString();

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
            'monthlyRevenue',
            'totalUnitsSold',
            'totalReceipts',
            'salesReport',
            'employees',
            'products',
            'receiptSearch',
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
            'employee_id'         => 'required|integer',
            'payment_method'      => 'required|string|max:30',
            'items'               => 'required|array|min:1',
            'items.*.product_id'    => 'required|integer',
            'items.*.quantity_sold' => 'required|integer|min:1',
        ]);

        try {
            $newSaleId = DB::transaction(function () use ($request) {
                // Initialize session variable @sale_id = NULL for a new receipt
                DB::statement('SET @sale_id = NULL');

                foreach ($request->items as $item) {
                    DB::statement('CALL SP_AddSaleRecord(@sale_id, ?, ?, ?, ?)', [
                        $request->employee_id,
                        strtoupper(trim($request->payment_method)),
                        $item['product_id'],
                        $item['quantity_sold'],
                    ]);
                }

                $result = DB::selectOne('SELECT @sale_id AS sales_id');
                return $result->sales_id ?? null;
            });

            return back()->with('success', "Receipt #{$newSaleId} recorded successfully via SP_AddSaleRecord & Triggers!");
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->withInput()->with('error', "SQL Trigger Blocked Sale: {$sqlError}");
        }
    }
}
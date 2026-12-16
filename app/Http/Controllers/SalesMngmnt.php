<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SalesMngmnt extends Controller
{
    public function index(Request $request)
    {
        // ==========================================
        // 1. SHARED / REPORT FILTERS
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

        $applySharedFilters = function ($query) use ($reportMonth, $reportYear, $reportEmployeeId) {
            $query->when($reportMonth, function ($q, $m) {
                $q->whereMonth('s.sales_date', (int) $m);
            })->when($reportYear, function ($q, $y) {
                $q->whereYear('s.sales_date', (int) $y);
            })->when($reportEmployeeId, function ($q, $empId) {
                $q->where('s.employee_id', (int) $empId);
            });
        };

        // ==========================================
        // 2. ITEMIZED SALES LOG (Unique Receipts, 10 per page)
        // ==========================================
        $salesQuery = Sale::query()
            ->from('Sales_T as s')
            ->with([
                'employee:employee_id,first_name,middle_name,last_name',
                'details' => function ($q) {
                    $q->orderBy('sales_detail_id', 'asc');
                },
                'details.product:product_id,product_name,category,unit_price',
            ])
            ->when($reportMonth, function ($q, $m) {
                $q->whereMonth('s.sales_date', (int) $m);
            })
            ->when($reportYear, function ($q, $y) {
                $q->whereYear('s.sales_date', (int) $y);
            })
            ->when($reportEmployeeId, function ($q, $empId) {
                $q->where('s.employee_id', (int) $empId);
            })
            ->when($receiptSearch, function ($q, $rs) {
                $cleanId = ltrim(trim($rs), '#');
                if ($cleanId !== '') {
                    $q->where('s.sales_id', 'LIKE', "%{$cleanId}%");
                }
            })
            ->when($paymentMethod, function ($q, $pm) {
                $q->whereRaw('UPPER(TRIM(s.payment_method)) = ?', [strtoupper(trim($pm))]);
            })
            ->when($logDateFrom, function ($q, $from) {
                $q->whereDate('s.sales_date', '>=', $from);
            })
            ->when($logDateTo, function ($q, $to) {
                $q->whereDate('s.sales_date', '<=', $to);
            })
            ->when($search, function ($q, $term) {
                $cleanTerm = trim($term);
                if ($cleanTerm !== '') {
                    $q->where(function ($sub) use ($cleanTerm) {
                        $sub->whereRaw("DATE_FORMAT(s.sales_date, '%Y-%m-%d %M %D %Y %b %h:%i %p') LIKE ?", ["%{$cleanTerm}%"])
                            ->orWhereHas('employee', function ($eq) use ($cleanTerm) {
                                $eq->where('first_name', 'LIKE', "%{$cleanTerm}%")
                                    ->orWhere('middle_name', 'LIKE', "%{$cleanTerm}%")
                                    ->orWhere('last_name', 'LIKE', "%{$cleanTerm}%");
                            })
                            ->orWhereHas('details.product', function ($pq) use ($cleanTerm) {
                                $pq->where('product_name', 'LIKE', "%{$cleanTerm}%")
                                    ->orWhere('category', 'LIKE', "%{$cleanTerm}%");
                            });
                    });
                }
            })
            ->orderByDesc('s.sales_date')
            ->orderByDesc('s.sales_id');

        $matchingSales = $salesQuery->get();

        $groupedReceipts = $matchingSales->map(function (Sale $sale) {
            $cashierName = trim(implode(' ', array_filter([
                $sale->employee->first_name ?? null,
                $sale->employee->middle_name ?? null,
                $sale->employee->last_name ?? null,
            ])));

            $consolidatedItems = $sale->details
                ->groupBy('product_id')
                ->map(function ($prodDetails) {
                    $firstDetail = $prodDetails->first();
                    $totalQty    = (int) $prodDetails->sum(fn ($d) => (int) $d->quantity_sold);

                    $lineSubtotal = round((float) $prodDetails->sum(function ($d) {
                        if (! is_null($d->subtotal_price) && (float) $d->subtotal_price > 0) {
                            return (float) $d->subtotal_price;
                        }
                        return ((int) $d->quantity_sold) * ((float) $d->unit_price_sold);
                    }), 2);

                    $unitPrice = $totalQty > 0
                        ? round($lineSubtotal / $totalQty, 2)
                        : (float) ($firstDetail->unit_price_sold ?? 0);

                    return (object) [
                        'product_id'      => (int) $firstDetail->product_id,
                        'product_name'    => $firstDetail->product->product_name ?? '—',
                        'category'        => $firstDetail->product->category ?? '—',
                        'quantity_sold'   => $totalQty,
                        'unit_price_sold' => $unitPrice,
                        'subtotal_price'  => $lineSubtotal,
                    ];
                })
                ->values();

            $computedItemsTotal = round((float) $consolidatedItems->sum('subtotal_price'), 2);
            $saleRecordTotal    = (float) ($sale->total_amount ?? 0);
            $receiptTotal       = $saleRecordTotal > 0 ? round($saleRecordTotal, 2) : $computedItemsTotal;

            return (object) [
                'sales_id'       => (int) $sale->sales_id,
                'sales_date'     => $sale->sales_date,
                'cashier_name'   => $cashierName !== '' ? $cashierName : '—',
                'payment_method' => $sale->payment_method,
                'total_amount'   => $receiptTotal,
                'receipt_total'  => $receiptTotal,
                'total_units'    => (int) $consolidatedItems->sum('quantity_sold'),
                'items'          => $consolidatedItems,
            ];
        })->values();

        $totalReceipts  = $groupedReceipts->count();
        $totalUnitsSold = (int) $groupedReceipts->sum('total_units');
        $totalRevenue   = round((float) $groupedReceipts->sum('receipt_total'), 2);

        $targetMonth = $reportMonth ?: now()->month;
        $targetYear  = $reportYear ?: now()->year;

        $monthlyRevenue = round((float) DB::table('Sales_T as s')
            ->whereMonth('s.sales_date', (int) $targetMonth)
            ->whereYear('s.sales_date', (int) $targetYear)
            ->when($reportEmployeeId, function ($q, $empId) {
                $q->where('s.employee_id', (int) $empId);
            })
            ->sum('s.total_amount'), 2);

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
        // - receipts: distinct receipts where product was bought
        // - units_sold: total units of product across those receipts
        // - total_sales: sum of Sales_T.total_amount across those receipts
        // ==========================================
        $filteredSalesSub = DB::table('Sales_T as s')
            ->select('s.sales_id', 's.total_amount')
            ->tap($applySharedFilters)
            ->when($reportDateFrom, function ($q, $from) {
                $q->whereDate('s.sales_date', '>=', $from);
            })
            ->when($reportDateTo, function ($q, $to) {
                $q->whereDate('s.sales_date', '<=', $to);
            });

        $productSaleTotalsSub = DB::table('Sales_Detail_T as sd')
            ->joinSub($filteredSalesSub, 'fs', function ($join) {
                $join->on('sd.sales_id', '=', 'fs.sales_id');
            })
            ->select(
                'sd.product_id',
                'sd.sales_id',
                'fs.total_amount',
                DB::raw('SUM(sd.quantity_sold) AS sale_product_units')
            )
            ->groupBy('sd.product_id', 'sd.sales_id', 'fs.total_amount');

        $salesReport = DB::table('Product_T as p')
            ->joinSub($productSaleTotalsSub, 'pst', function ($join) {
                $join->on('p.product_id', '=', 'pst.product_id');
            })
            ->select(
                'p.product_id',
                'p.product_name',
                'p.category',
                DB::raw('COUNT(DISTINCT pst.sales_id) AS receipt_count'),
                DB::raw('SUM(pst.sale_product_units) AS units_sold'),
                DB::raw('SUM(pst.total_amount) AS total_sales')
            )
            ->groupBy('p.product_id', 'p.product_name', 'p.category')
            ->orderByDesc('total_sales')
            ->orderBy('p.product_name')
            ->paginate(10, ['*'], 'report_page')
            ->withQueryString();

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
            $newSaleId = $result->sales_id ?? null;

            return back()->with('success', "Receipt #{$newSaleId} recorded successfully via SP_AddSaleRecord & Triggers!");
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';
            return back()->withInput()->with('error', "SQL Trigger Blocked Sale: {$sqlError}");
        }
    }
}
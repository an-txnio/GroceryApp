<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductMngmnt extends Controller
{
    // NORMALIZE PRODUCT INPUT
    private function normalizeProductInput(Request $request)
    {
        $request->merge([
            'product_name' => is_string($request->input('product_name'))
                ? trim($request->input('product_name'))
                : $request->input('product_name'),

            'category' => is_string($request->input('category'))
                ? trim($request->input('category'))
                : $request->input('category'),
        ]);
    }

    // LATEST STOCK PURCHASE UNIT COST FOR A PRODUCT
    private function latestPurchaseUnitCost(int $productId): ?float
    {
        $cost = DB::table('Stock_Purchase_Detail_T')
            ->where('product_id', $productId)
            ->orderByDesc('delivery_date')
            ->orderByDesc('stock_purchase_detail_id')
            ->value('unit_cost');

        return $cost !== null ? (float) $cost : null;
    }

    // PRODUCT LIST
    public function index(Request $request)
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

        // Show active products only with computed unit_price = latest unit_cost * markup_perc when available
        $query = Product::query()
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

        // Search by Product ID or Product Name ONLY
        if ($request->filled('search')) {
            $search = trim($request->search);

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('p.product_id', 'like', '%' . $search . '%')
                      ->orWhere('p.product_name', 'like', '%' . $search . '%');
                });
            }
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('p.category', $request->category);
        }

        // Stock filters
        if ($request->filter == 'low_stock') {
            $query->whereBetween('p.total_quantity', [1, 20]);
        }

        if ($request->filter == 'out_of_stock') {
            $query->where('p.total_quantity', 0);
        }

        // Sorting
        switch ($request->sort) {
            case 'id_asc':
                $query->orderBy('p.product_id', 'asc');
                break;
            case 'id_desc':
                $query->orderBy('p.product_id', 'desc');
                break;
            case 'stock_asc':
                $query->orderBy('p.total_quantity', 'asc')
                      ->orderBy('p.product_id', 'asc');
                break;
            default:
                $query->orderBy('p.product_name', 'asc')
                      ->orderBy('p.product_id', 'asc');
                break;
        }

        // Pagination with filters preserved
        $products = $query->paginate(10)->withQueryString();

        // Categories for dropdown
        $categories = Product::where('is_active', 1)
            ->whereNotNull('category')
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('product.product', compact(
            'products',
            'categories'
        ));
    }

    // ADD PRODUCT
    public function store(Request $request)
    {
        $this->normalizeProductInput($request);

        $validated = $request->validate([
            'product_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique((new Product)->getTable(), 'product_name'),
            ],
            'category' => [
                'required',
                'string',
                'max:50',
            ],
            'markup_perc' => [
                'required',
                'numeric',
                'min:1.00',
                'max:9.99',
                'decimal:0,2',
            ],
            'unit_price' => [
                'required',
                'numeric',
                'gt:0',
                'max:99999999.99',
                'decimal:0,2',
            ],
        ], [
            'product_name.required' => 'Please enter a product name.',
            'product_name.max' => 'Product name cannot exceed 100 characters.',
            'product_name.unique' => 'This product name already exists.',
            'category.required' => 'Please select a category.',
            'category.max' => 'Category cannot exceed 50 characters.',
            'markup_perc.required' => 'Please enter a markup multiplier.',
            'markup_perc.numeric' => 'Markup must be a valid number.',
            'markup_perc.min' => 'Markup multiplier must be at least 1.00.',
            'markup_perc.max' => 'Markup cannot exceed 9.99.',
            'markup_perc.decimal' => 'Markup can have a maximum of 2 decimal places.',
            'unit_price.required' => 'Please enter a unit price.',
            'unit_price.numeric' => 'Unit price must be a valid number.',
            'unit_price.gt' => 'Unit price must be greater than zero.',
            'unit_price.max' => 'Unit price exceeds allowed maximum.',
            'unit_price.decimal' => 'Unit price can have a maximum of 2 decimal places.',
        ]);

        $unitPrice = round((float) $validated['unit_price'], 2);

        try {
            DB::statement('CALL SP_AddProduct(?, ?, ?, ?)', [
                $validated['product_name'],
                $validated['category'],
                round((float) $validated['markup_perc'], 2),
                $unitPrice,
            ]);

            return redirect()
                ->route('products.index')
                ->with('success', 'Product added successfully via SP_AddProduct & TR_Product_In_Validate.');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';

            return back()
                ->withInput()
                ->with('error', "SP_AddProduct / TR_Product_In_Validate blocked insert: {$sqlError}");
        }
    }

    // EDIT PRODUCT
    public function edit($id)
    {
        $product = Product::where('is_active', 1)
            ->findOrFail($id);

        $latestCost = $this->latestPurchaseUnitCost((int) $product->product_id);
        if ($latestCost !== null) {
            $product->unit_price = round($latestCost * (float) $product->markup_perc, 2);
        }

        return response()->json($product);
    }

    // UPDATE PRODUCT
    public function update(Request $request, $id)
    {
        $product = Product::where('is_active', 1)
            ->findOrFail($id);

        $this->normalizeProductInput($request);

        $validated = $request->validate([
            'product_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique($product->getTable(), 'product_name')
                    ->ignore($product->getKey(), $product->getKeyName()),
            ],
            'category' => [
                'required',
                'string',
                'max:50',
            ],
            'markup_perc' => [
                'required',
                'numeric',
                'min:1.00',
                'max:9.99',
                'decimal:0,2',
            ],
            'unit_price' => [
                'nullable',
                'numeric',
                'gt:0',
                'max:99999999.99',
                'decimal:0,2',
            ],
        ], [
            'product_name.required' => 'Please enter a product name.',
            'product_name.max' => 'Product name cannot exceed 100 characters.',
            'product_name.unique' => 'This product name already exists.',
            'category.required' => 'Please select a category.',
            'category.max' => 'Category cannot exceed 50 characters.',
            'markup_perc.required' => 'Please enter a markup multiplier.',
            'markup_perc.numeric' => 'Markup must be a valid number.',
            'markup_perc.min' => 'Markup multiplier must be at least 1.00.',
            'markup_perc.max' => 'Markup cannot exceed 9.99.',
            'markup_perc.decimal' => 'Markup can have a maximum of 2 decimal places.',
            'unit_price.numeric' => 'Unit price must be a valid number.',
            'unit_price.gt' => 'Unit price must be greater than zero.',
            'unit_price.max' => 'Unit price exceeds allowed maximum.',
            'unit_price.decimal' => 'Unit price can have a maximum of 2 decimal places.',
        ]);

        $markupPerc = round((float) $validated['markup_perc'], 2);
        $latestCost = $this->latestPurchaseUnitCost((int) $product->product_id);

        if ($latestCost !== null) {
            $computedUnitPrice = round($latestCost * $markupPerc, 2);
        } elseif (! empty($validated['unit_price'])) {
            $computedUnitPrice = round((float) $validated['unit_price'], 2);
        } else {
            $computedUnitPrice = round((float) $product->unit_price, 2);
        }

        try {
            DB::statement('CALL SP_UpdateProduct(?, ?, ?, ?, ?)', [
                $product->product_id,
                $validated['product_name'],
                $validated['category'],
                $markupPerc,
                $computedUnitPrice,
            ]);

            return redirect()
                ->route('products.index')
                ->with('success', 'Product updated successfully via SP_UpdateProduct & TR_Product_Up_Validate.');
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database validation error.';

            return back()
                ->withInput()
                ->with('error', "SP_UpdateProduct / TR_Product_Up_Validate blocked update: {$sqlError}");
        }
    }

    // MOVE PRODUCT TO TRASH
    public function destroy($id)
    {
        $product = Product::where('is_active', 1)
            ->findOrFail($id);

        try {
            DB::statement('CALL SP_DeactivateProduct(?)', [$product->product_id]);

            return redirect()
                ->route('products.index')
                ->with(
                    'success',
                    'Product moved to Trash successfully via SP_DeactivateProduct. You can restore it anytime.'
                );
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Error deactivating product.';

            return redirect()
                ->route('products.index')
                ->with('error', "SP_DeactivateProduct blocked action: {$sqlError}");
        }
    }

    // VIEW TRASH
    public function trash()
    {
        $products = Product::where('is_active', 0)
            ->orderBy('product_name', 'asc')
            ->orderBy('product_id', 'asc')
            ->paginate(10);

        return view('trash', compact('products'));
    }

    // RESTORE PRODUCT
    public function restore($id)
    {
        $product = Product::where('is_active', 0)
            ->findOrFail($id);

        try {
            DB::statement('CALL SP_RestoreProduct(?)', [$product->product_id]);

            return redirect()
                ->route('trash')
                ->with(
                    'success',
                    'Product restored successfully via SP_RestoreProduct. It is now available in the product list.'
                );
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Error restoring product.';

            return redirect()
                ->route('trash')
                ->with('error', "SP_RestoreProduct blocked action: {$sqlError}");
        }
    }

    // PERMANENTLY DELETE PRODUCT
    public function forceDelete($id)
    {
        $product = Product::where('is_active', 0)
            ->findOrFail($id);

        // Prevent deletion if product has purchase history
        $hasPurchases = DB::table('Stock_Purchase_Detail_T')
            ->where('product_id', $product->product_id)
            ->exists();

        // Prevent deletion if product has sales history
        $hasSales = DB::table('Sales_Detail_T')
            ->where('product_id', $product->product_id)
            ->exists();

        if ($hasPurchases || $hasSales) {
            return redirect()
                ->route('trash')
                ->with(
                    'error',
                    'This product cannot be permanently deleted because it has existing purchase or sales records. You can leave it in Trash instead.'
                );
        }

        $product->delete();

        return redirect()
            ->route('trash')
            ->with('success', 'Product permanently deleted.');
    }
}
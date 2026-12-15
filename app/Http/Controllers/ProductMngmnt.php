<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\Product;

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
                : $request->input('category')
        ]);
    }


    // PRODUCT LIST
    public function index(Request $request)
    {
        // Show active products only
        $query = Product::where('is_active', 1);

        // Search by product name or category
        if ($request->filled('search')) {

            $search = trim($request->search);

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('product_name', 'like', '%' . $search . '%')
                      ->orWhere('category', 'like', '%' . $search . '%');
                });
            }
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Stock filters
        if ($request->filter == 'low_stock') {
            $query->whereBetween('total_quantity', [1, 20]);
        }

        if ($request->filter == 'out_of_stock') {
            $query->where('total_quantity', 0);
        }

        // Sorting
        if ($request->sort == 'stock_asc') {
            $query->orderBy('total_quantity', 'asc');
        } else {
            $query->orderBy('product_name', 'asc');
        }

        // Stable ordering for pagination
        $query->orderBy('product_id', 'asc');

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
                Rule::unique((new Product)->getTable(), 'product_name')
            ],

            'category' => [
                'required',
                'string',
                'max:50'
            ],

            'markup_perc' => [
                'required',
                'numeric',
                'min:0',
                'max:9.99',
                'decimal:0,2'
            ]
        ], [
            'product_name.required' => 'Please enter a product name.',
            'product_name.max' => 'Product name cannot exceed 100 characters.',
            'product_name.unique' => 'This product name already exists.',

            'category.required' => 'Please select a category.',
            'category.max' => 'Category cannot exceed 50 characters.',

            'markup_perc.required' => 'Please enter a markup value.',
            'markup_perc.numeric' => 'Markup must be a valid number.',
            'markup_perc.min' => 'Markup cannot be negative.',
            'markup_perc.max' => 'Markup cannot exceed 9.99.',
            'markup_perc.decimal' => 'Markup can have a maximum of 2 decimal places.'
        ]);

        Product::create([
            'product_name' => $validated['product_name'],
            'category' => $validated['category'],
            'markup_perc' => $validated['markup_perc'],
            'unit_price' => 0,
            'total_quantity' => 0,
            'is_active' => 1
        ]);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product added successfully.');
    }


    // EDIT PRODUCT
    public function edit($id)
    {
        $product = Product::where('is_active', 1)
            ->findOrFail($id);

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
                    ->ignore($product->getKey(), $product->getKeyName())
            ],

            'category' => [
                'required',
                'string',
                'max:50'
            ],

            'markup_perc' => [
                'required',
                'numeric',
                'min:0',
                'max:9.99',
                'decimal:0,2'
            ]
        ], [
            'product_name.required' => 'Please enter a product name.',
            'product_name.max' => 'Product name cannot exceed 100 characters.',
            'product_name.unique' => 'This product name already exists.',

            'category.required' => 'Please select a category.',
            'category.max' => 'Category cannot exceed 50 characters.',

            'markup_perc.required' => 'Please enter a markup value.',
            'markup_perc.numeric' => 'Markup must be a valid number.',
            'markup_perc.min' => 'Markup cannot be negative.',
            'markup_perc.max' => 'Markup cannot exceed 9.99.',
            'markup_perc.decimal' => 'Markup can have a maximum of 2 decimal places.'
        ]);

        $product->update([
            'product_name' => $validated['product_name'],
            'category' => $validated['category'],
            'markup_perc' => $validated['markup_perc']
        ]);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully.');
    }


    // MOVE PRODUCT TO TRASH
    public function destroy($id)
    {
        $product = Product::where('is_active', 1)
            ->findOrFail($id);

        $product->update([
            'is_active' => 0
        ]);

        return redirect()
            ->route('products.index')
            ->with(
                'success',
                'Product moved to Trash successfully. You can restore it anytime.'
            );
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

        $product->update([
            'is_active' => 1
        ]);

        return redirect()
            ->route('trash')
            ->with(
                'success',
                'Product restored successfully. It is now available in the product list.'
            );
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
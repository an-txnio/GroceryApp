<?php

namespace App\Http\Controllers;

use App\Models\Pos;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PosController extends Controller
{
    // GET /pos
    public function pos(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $cart   = session('pos_cart', []);

        return view('pos.pos', [
            'cashiers'       => Pos::cashiers(),
            'products'       => Pos::availableProducts($search),
            'paymentMethods' => Pos::PAYMENT_METHODS,
            'search'         => $search,
            'cart'           => Pos::cartSummary($cart),
        ]);
    }

    // POST /pos/cart
    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:Product_T,product_id'],
            'quantity'   => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'product_id.required' => 'Please select a product.',
        ]);

        $product = Product::findOrFail($data['product_id']);
        $cart    = session('pos_cart', []);
        $newQty  = ($cart[$product->product_id] ?? 0) + (int) $data['quantity'];

        if (! $product->is_active || $newQty > $product->total_quantity) {
            return back()
                ->withInput()
                ->withErrors(['items' => "Not enough stock for {$product->product_name}. Available: {$product->total_quantity}."]);
        }

        $cart[$product->product_id] = $newQty;
        session(['pos_cart' => $cart]);

        return redirect()->route('pos.index', ['search' => $request->input('search')]);
    }

    // DELETE /pos/cart/{productId}
    public function removeFromCart(Request $request, int $productId)
    {
        $cart = session('pos_cart', []);
        unset($cart[$productId]);
        session(['pos_cart' => $cart]);

        return redirect()->route('pos.index', ['search' => $request->input('search')]);
    }

    // DELETE /pos/cart
    public function clearCart(Request $request)
    {
        session()->forget('pos_cart');

        return redirect()->route('pos.index', ['search' => $request->input('search')]);
    }

    // POST /pos/checkout
    public function checkout(Request $request)
    {
        $data = $request->validate([
            'employee_id'    => ['required', 'integer', Rule::exists('Employee_T', 'employee_id')->where('is_active', true)],
            'payment_method' => ['required', Rule::in(Pos::PAYMENT_METHODS)],
        ]);

        $cart = session('pos_cart', []);

        if (empty($cart)) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Add at least one product to the cart before checkout.']);
        }

        $items = [];
        foreach ($cart as $productId => $quantity) {
            $items[] = ['product_id' => $productId, 'quantity' => $quantity];
        }

        $sale = Pos::checkout(
            (int) $data['employee_id'],
            $data['payment_method'],
            $items
        );

        session()->forget('pos_cart');

        return redirect()->route('pos.index')->with(
            'success',
            'Sale #' . $sale->sales_id . ' completed. Total: ₱' . number_format($sale->total_amount, 2)
        );
    }
}
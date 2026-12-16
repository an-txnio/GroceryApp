<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Pos;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PosController extends Controller
{
    private const ALLOWED_PAYMENT_METHODS = ['CASH', 'GCASH', 'MAYA'];

    private function activeCashiers()
    {
        return Employee::where('is_active', 1)
            ->whereRaw("UPPER(TRIM(role)) = 'CASHIER'")
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    private function activeProducts(string $search = '')
    {
        return Pos::pricedProductsQuery()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('p.product_name', 'like', "%{$search}%")
                        ->orWhere('p.category', 'like', "%{$search}%");
                });
            })
            ->orderBy('p.product_name')
            ->orderBy('p.product_id')
            ->get();
    }

    private function allowedPaymentMethods(): array
    {
        $sourceMethods = defined(Pos::class . '::PAYMENT_METHODS')
            ? (array) Pos::PAYMENT_METHODS
            : self::ALLOWED_PAYMENT_METHODS;

        $normalized = array_values(array_unique(array_filter(
            array_map(fn ($method) => strtoupper(trim((string) $method)), $sourceMethods),
            fn ($method) => in_array($method, self::ALLOWED_PAYMENT_METHODS, true)
        )));

        return ! empty($normalized) ? $normalized : self::ALLOWED_PAYMENT_METHODS;
    }

    // GET /pos
    public function pos(Request $request)
    {
        $search         = trim((string) $request->query('search', ''));
        $cart           = session('pos_cart', []);
        $paymentMethods = $this->allowedPaymentMethods();

        // Prune any inactive or non-existent products from session cart
        if (! empty($cart)) {
            $activeIds = Product::where('is_active', 1)
                ->whereIn('product_id', array_keys($cart))
                ->pluck('product_id')
                ->all();

            $filteredCart = array_intersect_key($cart, array_flip($activeIds));
            if ($filteredCart !== $cart) {
                $cart = $filteredCart;
                session(['pos_cart' => $cart]);
            }
        }

        return view('pos.pos', [
            'cashiers'       => $this->activeCashiers(),
            'products'       => $this->activeProducts($search),
            'paymentMethods' => $paymentMethods,
            'search'         => $search,
            'cart'           => Pos::cartSummary($cart),
        ]);
    }

    // POST /pos/cart
    public function addToCart(Request $request)
    {
        $data = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('Product_T', 'product_id')->where(fn ($q) => $q->where('is_active', 1)),
            ],
            'quantity'   => ['required', 'integer', 'min:1', 'max:100000'],
        ], [
            'product_id.required' => 'Please select an active product.',
            'product_id.exists'   => 'Selected product is inactive or does not exist.',
        ]);

        $product = Pos::pricedProductsQuery()->where('p.product_id', $data['product_id'])->firstOrFail();
        $cart    = session('pos_cart', []);
        $newQty  = ($cart[$product->product_id] ?? 0) + (int) $data['quantity'];

        if ($newQty > $product->total_quantity) {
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
        $paymentMethods = $this->allowedPaymentMethods();

        $request->merge([
            'payment_method' => strtoupper(trim((string) $request->input('payment_method', ''))),
        ]);

        $data = $request->validate([
            'employee_id'    => [
                'required',
                'integer',
                Rule::exists('Employee_T', 'employee_id')
                    ->where(fn ($q) => $q->where('is_active', 1)->whereRaw("UPPER(TRIM(role)) = 'CASHIER'")),
            ],
            'payment_method' => ['required', Rule::in($paymentMethods)],
        ], [
            'employee_id.exists' => 'Selected staff member is inactive or not an active cashier.',
            'payment_method.in'  => 'Please select a valid payment method (CASH, GCASH, or MAYA).',
        ]);

        $cart = session('pos_cart', []);

        if (empty($cart)) {
            return back()
                ->withInput()
                ->withErrors(['items' => 'Add at least one product to the cart before checkout.']);
        }

        $items = [];
        foreach ($cart as $productId => $quantity) {
            $product = Pos::pricedProductsQuery()->where('p.product_id', $productId)->first();
            if (! $product) {
                unset($cart[$productId]);
                session(['pos_cart' => $cart]);

                return back()
                    ->withInput()
                    ->withErrors(['items' => 'One or more items in your cart became inactive and were removed. Please review your cart.']);
            }

            $items[] = [
                'product_id' => (int) $productId,
                'quantity'   => (int) $quantity,
            ];
        }

        try {
            $sale = Pos::checkout(
                (int) $data['employee_id'],
                $data['payment_method'],
                $items
            );
        } catch (QueryException $e) {
            $sqlError = $e->errorInfo[2] ?? 'Database error during checkout.';

            return back()
                ->withInput()
                ->with('error', "Checkout blocked by database rule: {$sqlError}");
        }

        session()->forget('pos_cart');

        return redirect()->route('pos.index')->with(
            'success',
            'Sale #' . $sale->sales_id . ' completed. Total: ₱' . number_format($sale->total_amount, 2)
        );
    }
}
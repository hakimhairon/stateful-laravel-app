<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SessionCartController
{
    /**
     * STATEFUL: Shopping cart stored in file-based session.
     * Session data is on local disk - user loses cart if routed to different container.
     */
    public function addToCart(Request $request)
    {
        $request->validate([
            'product_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'name' => 'required|string',
            'price' => 'required|numeric',
        ]);

        // STATEFUL: Session stored as file on local disk
        $cart = session()->get('cart', []);
        $productId = $request->input('product_id');

        if (isset($cart[$productId])) {
            $cart[$productId]['quantity'] += $request->input('quantity');
        } else {
            $cart[$productId] = [
                'name' => $request->input('name'),
                'price' => $request->input('price'),
                'quantity' => $request->input('quantity'),
            ];
        }

        session()->put('cart', $cart);

        return response()->json([
            'message' => 'Item added to cart',
            'cart' => $cart,
            'total' => $this->calculateTotal($cart),
        ]);
    }

    public function viewCart()
    {
        $cart = session()->get('cart', []);
        return response()->json([
            'cart' => $cart,
            'total' => $this->calculateTotal($cart),
        ]);
    }

    public function clearCart()
    {
        session()->forget('cart');
        return response()->json(['message' => 'Cart cleared']);
    }

    private function calculateTotal(array $cart): float
    {
        return array_sum(array_map(fn($item) => $item['price'] * $item['quantity'], $cart));
    }
}

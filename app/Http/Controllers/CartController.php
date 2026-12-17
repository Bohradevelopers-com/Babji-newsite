<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use App\Support\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (! SiteContent::cartEnabled()) {
            return redirect()->route('quote')
                ->with('form_status', 'Online checkout is not enabled. Please request a quote instead.');
        }

        $site = SiteContent::get();
        $subtotal = Cart::subtotal();

        return view('cart.show', [
            'lines' => Cart::lines(),
            'subtotal' => $subtotal,
            'vat' => SiteContent::cartVatAmount($subtotal),
            'delivery' => SiteContent::cartDeliveryAmount($subtotal),
            'total' => SiteContent::cartGrandTotal($subtotal),
            'eyebrow' => $site['cart']['eyebrow'] ?? null,
            'title' => $site['cart']['heading'] ?? 'Cart',
            'intro' => $site['cart']['intro'] ?? null,
            'empty' => $site['cart']['empty'] ?? 'Your cart is empty.',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! SiteContent::cartEnabled()) {
            return redirect()->route('quote');
        }

        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'qty' => ['required', 'integer', 'min:1', 'max:999'],
        ], [
            'product_id.required' => 'Choose a product to add.',
            'product_id.exists' => 'That product was not found.',
            'qty.required' => 'Enter a quantity.',
            'qty.min' => 'Quantity must be at least 1.',
            'qty.integer' => 'Quantity must be a whole number.',
        ], [
            'product_id' => 'product',
            'qty' => 'quantity',
        ]);

        $product = Product::query()->findOrFail($data['product_id']);
        if (! $product->isPurchasable()) {
            return back()->withErrors(['cart' => 'This product cannot be added to the cart.']);
        }

        Cart::add($product, (int) $data['qty']);

        return redirect()->route('cart')->with('form_status', 'Added to cart.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        if (! SiteContent::cartEnabled()) {
            return redirect()->route('quote');
        }

        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:0', 'max:999'],
        ], [], [
            'qty' => 'quantity',
        ]);

        if (! array_key_exists($product->id, Cart::raw())) {
            return redirect()->route('cart')->withErrors([
                'cart' => 'That product is not in your cart.',
            ]);
        }

        Cart::update($product, (int) $data['qty']);

        return redirect()->route('cart');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if (! SiteContent::cartEnabled()) {
            return redirect()->route('quote');
        }

        Cart::remove($product);

        return redirect()->route('cart')->with('form_status', 'Item removed.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCheckoutRequest;
use App\Models\Order;
use App\Models\PaymentBank;
use App\Support\Cart;
use App\Support\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(): View|RedirectResponse
    {
        if (! SiteContent::cartEnabled()) {
            return redirect()->route('quote');
        }

        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart');
        }

        $site = SiteContent::get();
        $customer = Auth::guard('customer')->user();
        $banks = SiteContent::bankTransferEnabled()
            ? PaymentBank::query()->active()->ordered()->get()
            : collect();

        $methods = [];
        if (SiteContent::codEnabled()) {
            $methods[Order::PAYMENT_COD] = Order::PAYMENT_METHODS[Order::PAYMENT_COD];
        }
        if (SiteContent::bankTransferEnabled() && $banks->isNotEmpty()) {
            $methods[Order::PAYMENT_BANK_TRANSFER] = Order::PAYMENT_METHODS[Order::PAYMENT_BANK_TRANSFER];
        }

        $subtotal = Cart::subtotal();
        $vat = SiteContent::cartVatAmount($subtotal);
        $delivery = SiteContent::cartDeliveryAmount($subtotal);
        $total = SiteContent::cartGrandTotal($subtotal);

        $intro = $site['checkout']['intro'] ?? 'Enter your details and choose an available payment method.';
        if (! isset($methods[Order::PAYMENT_BANK_TRANSFER])) {
            $intro = str_ireplace([' or bank transfer', ' and bank transfer', 'bank transfer'], '', $intro);
            $intro = trim(preg_replace('/\s+/', ' ', $intro) ?? $intro);
        }

        return view('checkout.show', [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'vat' => $vat,
            'delivery' => $delivery,
            'total' => $total,
            'customer' => $customer,
            'banks' => $banks,
            'methods' => $methods,
            'disclaimer' => SiteContent::bankTransferDisclaimer(),
            'eyebrow' => $site['checkout']['eyebrow'] ?? null,
            'title' => $site['checkout']['heading'] ?? 'Checkout',
            'intro' => $intro,
        ]);
    }

    public function store(StoreCheckoutRequest $request): RedirectResponse
    {
        $lines = Cart::lines();
        if ($lines->isEmpty()) {
            return redirect()->route('cart');
        }

        $methods = [];
        if (SiteContent::codEnabled()) {
            $methods[] = Order::PAYMENT_COD;
        }
        if (SiteContent::bankTransferEnabled()) {
            $methods[] = Order::PAYMENT_BANK_TRANSFER;
        }
        if ($methods === []) {
            return back()->withErrors(['payment_method' => 'No payment methods are available.']);
        }

        $data = $request->validated();
        $bankSnapshot = null;
        $paymentStatus = Order::PAYMENT_PENDING;

        if ($data['payment_method'] === Order::PAYMENT_BANK_TRANSFER) {
            $bank = PaymentBank::query()->active()->findOrFail($data['payment_bank_id']);
            $bankSnapshot = $bank->toCheckoutSnapshot();
            $paymentStatus = Order::PAYMENT_AWAITING_TRANSFER;
        }

        $subtotal = Cart::subtotal();
        $total = SiteContent::cartGrandTotal($subtotal);
        $customer = Auth::guard('customer')->user();

        $order = DB::transaction(function () use ($data, $lines, $subtotal, $total, $customer, $bankSnapshot, $paymentStatus) {
            $order = Order::query()->create([
                'customer_id' => $customer?->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'company' => $data['company'] ?? null,
                'address_line1' => $data['address_line1'],
                'address_line2' => $data['address_line2'] ?? null,
                'city' => $data['city'],
                'emirate' => $data['emirate'],
                'country' => $data['country'],
                'postal_code' => $data['postal_code'] ?? null,
                'status' => Order::STATUS_PENDING,
                'payment_method' => $data['payment_method'],
                'payment_status' => $paymentStatus,
                'payment_bank' => $bankSnapshot,
                'subtotal' => $subtotal,
                'total' => $total,
                'currency' => 'AED',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'sku' => $line['product']->sku,
                    'name' => $line['product']->display_name,
                    'unit_price' => $line['unit_price'],
                    'qty' => $line['qty'],
                    'line_total' => $line['line_total'],
                ]);
            }

            return $order;
        });

        Cart::clear();

        $request->session()->put('checkout.placed_order_id', $order->id);

        return redirect()->route('checkout.success', $order);
    }

    public function success(Order $order): View|RedirectResponse
    {
        if (! SiteContent::cartEnabled()) {
            return redirect()->route('home');
        }

        $customer = Auth::guard('customer')->user();
        if ($customer && $order->customer_id && (int) $order->customer_id !== (int) $customer->id) {
            abort(403);
        }

        $placedId = (int) session('checkout.placed_order_id');
        $ownsAsCustomer = $customer && $order->customer_id && (int) $order->customer_id === (int) $customer->id;
        if ($placedId !== (int) $order->id && ! $ownsAsCustomer) {
            return redirect()->route('home');
        }

        $site = SiteContent::get();

        return view('checkout.success', [
            'order' => $order->load('items'),
            'message' => $site['checkout_success'] ?? 'Thank you — your order is with our team.',
            'disclaimer' => SiteContent::bankTransferDisclaimer(),
        ]);
    }
}

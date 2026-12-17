<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class CustomerAccountController extends Controller
{
    public function show()
    {
        $customer = Auth::guard('customer')->user();

        return view('account.show', compact('customer'));
    }

    public function edit()
    {
        $customer = Auth::guard('customer')->user();

        return view('account.edit', compact('customer'));
    }

    public function update(Request $request)
    {
        $customer = Auth::guard('customer')->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:120'],
            'current_password' => ['nullable', 'string'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $emailChanging = strcasecmp((string) $customer->email, (string) $data['email']) !== 0;
        $passwordChanging = filled($data['password'] ?? null);

        if ($emailChanging || $passwordChanging) {
            if (! filled($data['current_password'] ?? null)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Enter your current password to change email or password.',
                ]);
            }

            if (! Hash::check((string) $data['current_password'], $customer->password)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Current password is incorrect.',
                ]);
            }
        }

        $customer->fill([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
        ]);

        if ($emailChanging) {
            $customer->email = $data['email'];
            $customer->email_verified_at = null;
        }

        if ($passwordChanging) {
            $customer->password = $data['password'];
        }

        $customer->save();

        if ($emailChanging) {
            $customer->sendEmailVerificationNotification();
        }

        return redirect()->route('account.show')
            ->with('form_status', $emailChanging
                ? 'Profile updated. Please verify your new email address.'
                : 'Profile updated.');
    }

    public function wishlist()
    {
        $customer = Auth::guard('customer')->user();

        return view('account.wishlist', compact('customer'));
    }

    public function purchases()
    {
        $customer = Auth::guard('customer')->user();

        // History is owned by customer_id only — never by bare email match.
        $orders = Order::query()
            ->with('items')
            ->where('customer_id', $customer->id)
            ->latest()
            ->paginate(10, ['*'], 'orders_page');

        $enquiries = Inquiry::query()
            ->with('product:id,name,sku,slug')
            ->where('customer_id', $customer->id)
            ->whereIn('type', ['quote', 'contact', 'catalogue', 'product', 'trade'])
            ->latest()
            ->paginate(10, ['*'], 'enquiries_page');

        return view('account.purchases', compact('customer', 'orders', 'enquiries'));
    }
}

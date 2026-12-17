<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Order;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerEmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user('customer')?->hasVerifiedEmail()) {
            return redirect()->route('account.show');
        }

        return view('auth.verify-email');
    }

    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $customer = $request->user('customer');

        if (! hash_equals((string) $customer->getKey(), $id)) {
            abort(403);
        }

        if (! hash_equals(sha1($customer->getEmailForVerification()), $hash)) {
            abort(403);
        }

        if (! $customer->hasVerifiedEmail()) {
            $customer->markEmailAsVerified();
            event(new Verified($customer));

            // Only after verification: attach guest checkout/enquiry history for this email.
            Order::query()
                ->whereNull('customer_id')
                ->where('email', $customer->email)
                ->update(['customer_id' => $customer->id]);

            Inquiry::query()
                ->whereNull('customer_id')
                ->where('email', $customer->email)
                ->update(['customer_id' => $customer->id]);
        }

        return redirect()->route('account.show')
            ->with('form_status', 'Email verified — thank you.');
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user('customer')?->hasVerifiedEmail()) {
            return redirect()->route('account.show');
        }

        $request->user('customer')->sendEmailVerificationNotification();

        return back()->with('form_status', 'Verification link sent.');
    }
}

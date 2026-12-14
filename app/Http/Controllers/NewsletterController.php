<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /** Stub: validates and thanks the visitor. Storing subscribers comes later. */
    public function store(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        return redirect()->to(url()->previous().'#newsletter')
            ->with('newsletter_status', 'Thanks! You will get our weekly stock, offers and price updates.');
    }
}

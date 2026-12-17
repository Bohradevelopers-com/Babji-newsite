<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use App\Support\HomepageContent;
use App\Support\MailerLite;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = strtolower($data['email']);

        Subscriber::updateOrCreate(
            ['email' => $email],
            [
                'is_active' => true,
                'source' => 'newsletter',
                'subscribed_at' => now(),
            ]
        );

        MailerLite::subscribe(['email' => $email], 'newsletter');

        $success = HomepageContent::get()['newsletter']['success']
            ?? 'Thanks! You will get our weekly stock, offers and price updates.';

        return redirect()->to(url()->previous().'#newsletter')
            ->with('newsletter_status', $success);
    }
}

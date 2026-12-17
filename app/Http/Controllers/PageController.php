<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Inquiry;
use App\Models\Page;
use App\Models\Product;
use App\Support\MailerLite;
use App\Support\SiteContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PageController extends Controller
{
    /** Temporary page for sections that are not built yet. */
    public function comingSoon(string $title)
    {
        return view('pages.coming-soon', compact('title'));
    }

    public function show(string $slug)
    {
        $page = Page::active()->where('slug', $slug)->firstOrFail();

        return match ($page->template) {
            'contact' => view('pages.contact', ['page' => $page, 'site' => SiteContent::get()]),
            'quote' => $this->quoteForm($page),
            'trade' => view('pages.trade', ['page' => $page, 'site' => SiteContent::get()]),
            default => view('pages.show', compact('page')),
        };
    }

    public function about()
    {
        $page = Page::active()->where('slug', 'about')->firstOrFail();

        // Brands featured on the About page (logos), in a stable display order.
        $aboutBrandNames = ['Grezo Flexo', 'Ometools', 'Tarq Max', 'Italiano', 'Stira', 'Sealo', 'Strike'];
        $order = array_flip($aboutBrandNames);
        $brands = Brand::active()
            ->whereIn('name', $aboutBrandNames)
            ->get(['id', 'name', 'slug', 'logo'])
            ->sortBy(fn (Brand $brand) => $order[$brand->name] ?? 999)
            ->values();

        if ($brands->isEmpty()) {
            $brands = Brand::active()->where('is_featured', true)->orderBy('sort')->orderBy('name')->take(7)->get(['id', 'name', 'slug', 'logo']);
        }

        return view('pages.about', compact('page', 'brands'));
    }

    public function contact()
    {
        return $this->show('contact');
    }

    public function quote(Request $request)
    {
        $page = Page::active()->where('slug', 'quote')->first();
        if (! $page) {
            $page = new Page([
                'title' => SiteContent::get()['quote']['heading'] ?? 'Request a quote',
                'slug' => 'quote',
                'template' => 'quote',
                'eyebrow' => SiteContent::get()['quote']['eyebrow'] ?? null,
                'content' => '<p>'.e(SiteContent::get()['quote']['intro'] ?? '').'</p>',
            ]);
        }

        return $this->quoteForm($page, $request->query('sku'));
    }

    public function tradeAccounts()
    {
        return $this->show('trade-accounts');
    }

    public function catalogue()
    {
        $site = SiteContent::get();

        return view('pages.catalogue', ['site' => $site]);
    }

    public function submitCatalogue(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);

        Inquiry::create([
            'type' => 'catalogue',
            'customer_id' => Auth::guard('customer')->id(),
            'name' => $data['name'] ?? 'Catalogue request',
            'email' => $data['email'],
            'message' => 'Please send the full product catalogue.',
            'status' => 'new',
        ]);

        MailerLite::subscribe([
            'email' => $data['email'],
            'name' => $data['name'] ?? null,
        ], 'catalogue');

        return redirect()->route('catalogue')
            ->with('form_status', SiteContent::get()['catalogue_request']['success'] ?? 'Thanks — we have your request and will contact you with the catalogue shortly.');
    }

    public function wishlist()
    {
        $site = SiteContent::get();

        return view('pages.wishlist', ['site' => $site]);
    }

    public function cart()
    {
        $site = SiteContent::get();

        return view('pages.simple', [
            'eyebrow' => $site['cart']['eyebrow'] ?? null,
            'title' => $site['cart']['heading'] ?? 'Cart',
            'intro' => $site['cart']['intro'] ?? null,
            'actions' => [
                ['label' => 'Request a quote', 'url' => route('quote'), 'primary' => true],
                ['label' => 'Browse products', 'url' => route('products.index'), 'primary' => false],
            ],
        ]);
    }

    public function compare()
    {
        $site = SiteContent::get();

        return view('pages.simple', [
            'eyebrow' => $site['compare']['eyebrow'] ?? null,
            'title' => $site['compare']['heading'] ?? 'Compare products',
            'intro' => $site['compare']['intro'] ?? null,
            'actions' => [
                ['label' => 'Browse products', 'url' => route('products.index'), 'primary' => true],
                ['label' => 'Request a quote', 'url' => route('quote'), 'primary' => false],
            ],
        ]);
    }

    public function submitContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        Inquiry::create([
            'type' => 'contact',
            'customer_id' => Auth::guard('customer')->id(),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
            'message' => $data['message'],
            'status' => 'new',
        ]);

        MailerLite::subscribe([
            'email' => $data['email'],
            'name' => $data['name'],
            'fields' => array_filter([
                'phone' => $data['phone'] ?? null,
                'company' => $data['company'] ?? null,
            ]),
        ], 'contact');

        return redirect()->route('contact')
            ->with('form_status', SiteContent::get()['contact']['success'] ?? 'Thanks — we will reply shortly.');
    }

    public function submitQuote(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['nullable', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:80'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $product = filled($data['sku'] ?? null)
            ? Product::where('sku', $data['sku'])->first()
            : null;

        Inquiry::create([
            'type' => 'quote',
            'customer_id' => Auth::guard('customer')->id(),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'] ?? null,
            'message' => $data['message'],
            'sku' => $data['sku'] ?? null,
            'product_id' => $product?->id,
            'status' => 'new',
        ]);

        MailerLite::subscribe([
            'email' => $data['email'],
            'name' => $data['name'],
            'fields' => array_filter([
                'phone' => $data['phone'] ?? null,
                'company' => $data['company'] ?? null,
            ]),
        ], 'quote');

        return redirect()->route('quote')
            ->with('form_status', SiteContent::get()['quote']['success'] ?? 'Quote request received.');
    }

    public function submitTrade(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'company' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        Inquiry::create([
            'type' => 'trade',
            'customer_id' => Auth::guard('customer')->id(),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'company' => $data['company'],
            'message' => $data['message'],
            'status' => 'new',
        ]);

        MailerLite::subscribe([
            'email' => $data['email'],
            'name' => $data['name'],
            'fields' => array_filter([
                'phone' => $data['phone'] ?? null,
                'company' => $data['company'],
            ]),
        ], 'trade');

        return redirect()->route('trade-accounts')
            ->with('form_status', SiteContent::get()['trade']['success'] ?? 'Application received.');
    }

    protected function quoteForm(Page $page, ?string $sku = null)
    {
        $product = $sku ? Product::active()->where('sku', $sku)->first() : null;

        return view('pages.quote', [
            'page' => $page,
            'site' => SiteContent::get(),
            'sku' => $sku,
            'product' => $product,
        ]);
    }
}

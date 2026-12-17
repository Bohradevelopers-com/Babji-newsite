<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class CmsPagesSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'slug' => 'about',
                'title' => 'About Us',
                'template' => 'default',
                'eyebrow' => null,
                'meta_title' => 'About Us | Babji Trading LLC',
                'meta_description' => 'Babji Trading LLC has supplied hardware, furniture fittings and tools from Dubai since 1995 — import, warehousing, local supply and export across the UAE and Gulf.',
                'meta_keywords' => 'Babji, about us, Dubai, hardware, furniture fittings, Grezo Flexo, Ometools',
                'content' => <<<'HTML'
<p>Babji Trading LLC., deal in Hardwares, Building materials, Furniture fittings, Router bits and Boring bits, Drill bits of various types, Kitchen cabinet fixing accessories, Fasteners and Screws of various type, Drawer slides, Concealed hinges, Circular saw blades for wood &amp; metal, Marble/Granite cutting blades, Cutting &amp; Grinding discs, Hand tools, Power tools etc.</p>
<p>We have been in this field since 1995 and right from the start we have been continuously working hard to stand firmly and have obtained a unique identity for our self in this field. We are trying and have been successful in fulfilling our commitment to our self and our customers in providing and maintaining high standards of Products,</p>
<h2>Services and Solutions</h2>
<p>Our main activity includes Import, Warehousing and Distribution which includes local supply and export. We are wholesaler, retailer and supplier to the companies, manufacturing unit and industries.</p>
<p>Our business activities are based on the following principles:</p>
<h3>Quality and Reliability</h3>
<p>We make sure that the products we deal in are of good quality and reliable. Our products are certified by us for the quality and performance and our customer’s peace of mind. Most of the items we deal in, have achieved quality certificate from different quality standards.</p>
<h3>Customer Satisfaction</h3>
<p>We study the Market demand and in a way we come to know the need of our regular and new customers. Therefore, we work hard to fulfill their requirement and see that they are satisfied. We believe that customer satisfaction is the only key to success. Dear Customer, we cannot spell S_CCESS without “U”.</p>
<h2>Our Aim</h2>
<p>We are continuously expanding our range of products. Through this website, we will bring to your notice our wide range of items that we stock. We aim at giving our customers variety and stock at one place. We bring, into our range, items of Economy &amp; Luxury, Commerce &amp; Prestige, Hobby &amp; Profession.</p>
<p>We strictly follow our principles in our business and due to this we have many satisfied customers locally and globally. This is our biggest achievement. We have also successfully achieved the sole distributorship for many branded products to represent in UAE &amp; Gulf markets.</p>
HTML,
            ],
            [
                'slug' => 'contact',
                'title' => 'Contact us',
                'template' => 'contact',
                'eyebrow' => 'Get in touch',
                'meta_title' => 'Contact Babji Trading LLC',
                'meta_description' => 'Contact Babji Trading LLC in Ras Al Khor Industrial Area, Dubai. Email sales@babji.com or call +971 4 2733291.',
                'meta_keywords' => 'Babji, contact, Dubai, Ras Al Khor',
                'content' => '<p>P.O.Box 27757, 18th Street, Ras al Khor Industrial Area 2, Al Aweer, Dubai, UAE.</p>',
            ],
            [
                'slug' => 'quote',
                'title' => 'Request a quote',
                'template' => 'quote',
                'eyebrow' => 'Trade pricing',
                'meta_title' => 'Request a quote | Babji Trading',
                'meta_description' => 'Request trade pricing from Babji Trading LLC. Share SKUs and quantities for availability and quotes.',
                'meta_keywords' => 'Babji, quote, trade pricing, wholesale',
                'content' => '<p>Share the SKUs and quantities you need. Our team will confirm availability and trade pricing.</p>',
            ],
            [
                'slug' => 'trade-accounts',
                'title' => 'Trade accounts',
                'template' => 'trade',
                'eyebrow' => 'Wholesale',
                'meta_title' => 'Trade accounts | Babji Trading',
                'meta_description' => 'Apply for a Babji trade account for segment pricing and priority supply for workshops, contractors and resellers.',
                'meta_keywords' => 'Babji, trade account, wholesale, UAE',
                'content' => '<p>Trade accounts unlock segment pricing and priority supply for workshops, contractors and resellers.</p>',
            ],
            [
                'slug' => 'career',
                'title' => 'Careers',
                'template' => 'default',
                'eyebrow' => 'Join the team',
                'meta_title' => 'Careers at Babji Trading LLC',
                'meta_description' => 'Interested in working with Babji Trading LLC in Dubai? Send your CV to sales@babji.com.',
                'meta_keywords' => 'Babji, careers, jobs, Dubai',
                'content' => <<<'HTML'
<p>Babji Trading LLC is based in Ras Al Khor Industrial Area, Dubai, and supports trade buyers across the UAE and export markets.</p>
<p>If you are interested in joining the team, email your CV and a short introduction to <a href="mailto:sales@babji.com">sales@babji.com</a>. Please include the role you are interested in and your earliest availability.</p>
<p>We review applications as roles open and will contact shortlisted candidates directly.</p>
HTML,
            ],
            [
                'slug' => 'terms',
                'title' => 'Terms of use',
                'template' => 'default',
                'eyebrow' => 'Legal',
                'meta_title' => 'Terms of use | Babji Trading',
                'meta_description' => 'Terms of use for the Babji Trading LLC website and trade enquiries.',
                'meta_keywords' => 'Babji, terms, legal',
                'content' => <<<'HTML'
<p>By using the Babji Trading LLC website you agree to use product information for legitimate trade enquiry purposes.</p>
<h2>Product information</h2>
<p>Descriptions, images, stock indicators and specifications are provided as a guide. They may change without notice as inventory and supplier data are updated.</p>
<h2>Pricing</h2>
<p>Displayed prices (where shown) are indicative only. Final trade pricing and availability are confirmed by our sales team on quote.</p>
<h2>Enquiries and orders</h2>
<p>Submitting a quote, contact, catalogue or trade-account form does not create a binding order. A sale is confirmed only when Babji accepts your order in writing or by invoice.</p>
<p>Questions about these terms: <a href="mailto:sales@babji.com">sales@babji.com</a>.</p>
HTML,
            ],
            [
                'slug' => 'privacy',
                'title' => 'Privacy policy',
                'template' => 'default',
                'eyebrow' => 'Legal',
                'meta_title' => 'Privacy policy | Babji Trading',
                'meta_description' => 'How Babji Trading LLC handles contact details submitted through quote, contact and newsletter forms.',
                'meta_keywords' => 'Babji, privacy, data',
                'content' => <<<'HTML'
<p>Babji Trading LLC (“Babji”, “we”) respects the privacy of trade customers and website visitors.</p>
<h2>Information we collect</h2>
<p>We collect contact details you submit through quote, contact, catalogue, trade-account and newsletter forms — typically name, email, phone, company and message content — so we can respond to your enquiry and, where requested, send stock or offer updates.</p>
<h2>How we use it</h2>
<p>We use this information to reply to enquiries, manage trade relationships and improve our services. We do not sell your personal data.</p>
<h2>Sharing</h2>
<p>We may use trusted service providers (for example email or newsletter tools) to process messages on our behalf. They may only use your data to provide that service.</p>
<h2>Your requests</h2>
<p>For access, correction or deletion requests, contact <a href="mailto:sales@babji.com">sales@babji.com</a>.</p>
HTML,
            ],
            [
                'slug' => 'return-policy',
                'title' => 'Return policy',
                'template' => 'default',
                'eyebrow' => 'Legal',
                'meta_title' => 'Return policy | Babji Trading',
                'meta_description' => 'Returns and exchanges for Babji trade orders are handled case by case with your sales representative.',
                'meta_keywords' => 'Babji, returns, policy',
                'content' => <<<'HTML'
<p>Babji Trading LLC supplies hardware and fittings primarily on a trade basis. Returns and exchanges are handled case by case.</p>
<h2>How to request a return</h2>
<p>Contact your Babji sales representative or email <a href="mailto:sales@babji.com">sales@babji.com</a> promptly after delivery. Include your invoice number, SKUs, quantities and the reason for the return.</p>
<h2>Condition</h2>
<p>Items should be unused, in original packaging where practical, and free from damage caused after delivery, unless we have agreed otherwise in writing.</p>
<h2>Special or cut goods</h2>
<p>Custom-cut, specially ordered or clearanced lines may not be returnable. Your sales representative will confirm eligibility when you enquire.</p>
HTML,
            ],
        ];

        foreach ($pages as $index => $data) {
            Page::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => $data['title'],
                    'template' => $data['template'],
                    'eyebrow' => $data['eyebrow'],
                    'content' => $data['content'],
                    'meta_title' => $data['meta_title'],
                    'meta_description' => $data['meta_description'],
                    'meta_keywords' => $data['meta_keywords'],
                    'is_active' => true,
                    'sort' => $index + 1,
                ]
            );
        }
    }
}

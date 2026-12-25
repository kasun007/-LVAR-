<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * About, FAQ, and Shipping and Returns (PAGE-1, PAGE-7, PAGE-8). The return
 * policy is placeholder text, marked as such, until the client confirms it
 * (REQUIREMENTS section 10). Safe to run again; it never overwrites a page
 * that has been changed.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $slug => [$title, $body]) {
            Page::query()->firstOrCreate(['slug' => $slug], ['title' => $title, 'body' => $body]);
        }
    }

    /** @return array<string, array{0: string, 1: array<string, mixed>}> */
    private function pages(): array
    {
        return [
            'about' => ['About us', [
                'intro' => 'We make clothes for everyday elegance: fewer pieces, better made, cut for the climate we live in.',
                'sections' => [
                    ['title' => 'Our story', 'items' => [
                        ['title' => 'Made for Sri Lanka', 'body' => 'We started in Colombo with a simple idea: clothes that look considered in an office, at a wedding lunch or on a weekend by the sea, and still feel cool at two in the afternoon.'],
                        ['title' => 'Cloth first', 'body' => 'Each collection starts with fabric. We choose linen, cotton and fluid satins that breathe and soften with wear, then draw the simplest shape that lets the cloth move.'],
                    ]],
                    ['title' => 'Our design philosophy', 'items' => [
                        ['title' => 'Fewer pieces, better made', 'body' => 'We would rather make one shirt you wear for years than five you wear once. Seams are finished, buttons are sewn to stay, and every piece is tried on before it is sold.'],
                        ['title' => 'Quiet colour', 'body' => 'Our palette is calm: whites, oat, black and a few deep colours that work together, so new pieces go with the ones you already own.'],
                        ['title' => 'Fit for real bodies', 'body' => 'We grade every size on real people and publish our measurements, so you can choose with confidence.'],
                    ]],
                ],
            ]],
            'faq' => ['Questions and answers', [
                'intro' => 'Answers to what customers ask us most. If yours is not here, write to us through the contact page.',
                'sections' => [
                    ['title' => 'Orders', 'items' => [
                        ['title' => 'Can I order without an account?', 'body' => 'Yes. You can check out as a guest. We send your confirmation by email with a link to your order.'],
                        ['title' => 'How do I know my order went through?', 'body' => 'You see a confirmation page with your order number, and we email you the same details.'],
                        ['title' => 'Can I change or cancel my order?', 'body' => 'Contact us as soon as you can. We can change or cancel an order until it has been packed.'],
                    ]],
                    ['title' => 'Payment', 'items' => [
                        ['title' => 'How can I pay?', 'body' => 'By credit or debit card through PayHere, our payment partner, or in cash when your order arrives.'],
                        ['title' => 'Is paying by card safe?', 'body' => 'Yes. You enter your card details on PayHere’s secure page. They never reach our servers.'],
                        ['title' => 'My payment did not go through. What now?', 'body' => 'Your bag is saved, so you can try again from your order page. If money left your account, it will return within a few working days, or contact us and we will help.'],
                    ]],
                    ['title' => 'Delivery', 'items' => [
                        ['title' => 'Where do you deliver?', 'body' => 'Everywhere in Sri Lanka.'],
                        ['title' => 'How long does delivery take?', 'body' => 'Standard delivery takes 2 to 4 working days. Express delivery reaches Colombo district the next working day.'],
                        ['title' => 'How much does delivery cost?', 'body' => 'Standard delivery is LKR 450 and express delivery is LKR 950. You see the price for your district before you pay.'],
                    ]],
                    ['title' => 'Sizing and care', 'items' => [
                        ['title' => 'How do I choose my size?', 'body' => 'Every product page has a size guide with body measurements. If you are between sizes, choose the larger for a relaxed fit.'],
                        ['title' => 'How do I care for linen?', 'body' => 'Wash cold on a gentle cycle and dry flat in the shade. Linen creases by nature; a cool iron on the reverse, or a little steam, smooths it.'],
                    ]],
                ],
            ]],
            'shipping-returns' => ['Shipping and returns', [
                'intro' => 'How we deliver your order, and what to do if something is not right.',
                'placeholder' => true,
                'sections' => [
                    ['title' => 'Shipping', 'items' => [
                        ['title' => 'Delivery areas', 'body' => 'We deliver to all 25 districts of Sri Lanka.'],
                        ['title' => 'Standard delivery', 'body' => 'LKR 450, in 2 to 4 working days.'],
                        ['title' => 'Express delivery', 'body' => 'LKR 950, the next working day, in Colombo district only.'],
                        ['title' => 'Tracking', 'body' => 'You can see your order’s progress in My Account, or from the link in your confirmation email.'],
                    ]],
                    ['title' => 'Returns', 'items' => [
                        ['title' => 'Placeholder: return period', 'body' => 'Placeholder text, to be confirmed by the store before launch. Unworn pieces with their tags may be returned within 14 days of delivery.'],
                        ['title' => 'Placeholder: how to return', 'body' => 'Placeholder text, to be confirmed by the store before launch. Contact us with your order number and we will arrange a collection.'],
                        ['title' => 'Placeholder: refunds', 'body' => 'Placeholder text, to be confirmed by the store before launch. Refunds are made to the original payment method within 7 working days of receiving the return.'],
                        ['title' => 'Pieces bought on offer', 'body' => 'Placeholder text, to be confirmed by the store before launch.'],
                    ]],
                ],
            ]],
        ];
    }
}

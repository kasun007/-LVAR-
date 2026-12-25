<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Http\Response;

/** A sitemap with one official address per page (DESIGN section 11). */
final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            route('home'),
            route('products.index'),
            route('products.new-arrivals'),
            route('collections.index'),
            route('pages.about'),
            route('pages.contact'),
            route('pages.faq'),
            route('pages.shipping-returns'),
        ];

        foreach (Category::query()->visible()->pluck('slug') as $slug) {
            $urls[] = route('products.index', ['category' => $slug]);
        }

        foreach (Collection::query()->visible()->pluck('slug') as $slug) {
            $urls[] = route('collections.show', $slug);
        }

        foreach (Product::query()->published()->orderBy('id')->pluck('slug') as $slug) {
            $urls[] = route('products.show', $slug);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $url) {
            $xml .= '<url><loc>'.htmlspecialchars($url, ENT_XML1).'</loc></url>';
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}

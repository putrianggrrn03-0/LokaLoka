<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Shop;

class SitemapController extends Controller
{
    public function index()
    {
        $urls = [
            [route('home'), null], [route('catalog'), null], [route('shops.index'), null],
            [route('logistics.directory'), null], [route('about'), null],
        ];

        foreach (Shop::visible()->latest('updated_at')->take(2000)->get(['slug', 'updated_at']) as $shop) {
            $urls[] = [route('shop.show', $shop->slug), $shop->updated_at];
        }
        foreach (Product::active()->latest('updated_at')->take(5000)->get(['slug', 'updated_at']) as $product) {
            $urls[] = [route('product.show', $product->slug), $product->updated_at];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as [$loc, $mod]) {
            $xml .= '  <url><loc>'.htmlspecialchars($loc, ENT_XML1).'</loc>'.($mod ? '<lastmod>'.$mod->toAtomString().'</lastmod>' : '')."</url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}

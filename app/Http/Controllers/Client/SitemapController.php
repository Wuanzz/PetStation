<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SpaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use XMLWriter;

class SitemapController extends Controller
{
    /**
     * Generate a dynamic XML sitemap for public storefront pages and active products.
     */
    public function __invoke(): Response
    {
        $products = Product::query()
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query->where('is_active', true))
            ->orderByDesc('updated_at')
            ->get(['slug', 'updated_at']);

        $latestProductUpdatedAt = $products->max('updated_at');
        $latestSpaUpdatedAt = SpaService::query()
            ->where('is_active', true)
            ->max('updated_at');

        $homeLastMod = $this->formatLastMod($latestProductUpdatedAt ?? $latestSpaUpdatedAt);
        $shopLastMod = $this->formatLastMod($latestProductUpdatedAt);
        $spaLastMod = $this->formatLastMod($latestSpaUpdatedAt);

        $writer = new XMLWriter;
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8');
        $writer->setIndent(true);

        $writer->startElement('urlset');
        $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');

        $this->writeUrl($writer, route('home'), $homeLastMod, 'daily', '1.0');
        $this->writeUrl($writer, route('shop.index'), $shopLastMod, 'daily', '0.9');
        $this->writeUrl($writer, route('spa.index'), $spaLastMod, 'weekly', '0.9');

        foreach ($products as $product) {
            $this->writeUrl(
                $writer,
                route('shop.show', $product->slug),
                $this->formatLastMod($product->updated_at),
                'weekly',
                '0.8'
            );
        }

        $writer->endElement();
        $writer->endDocument();

        return response($writer->outputMemory(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    private function writeUrl(
        XMLWriter $writer,
        string $loc,
        string $lastmod,
        string $changefreq,
        string $priority
    ): void {
        $writer->startElement('url');
        $writer->writeElement('loc', $loc);
        $writer->writeElement('lastmod', $lastmod);
        $writer->writeElement('changefreq', $changefreq);
        $writer->writeElement('priority', $priority);
        $writer->endElement();
    }

    private function formatLastMod(mixed $timestamp): string
    {
        if ($timestamp instanceof Carbon) {
            return $timestamp->toAtomString();
        }

        if (is_string($timestamp) && $timestamp !== '') {
            return Carbon::parse($timestamp)->toAtomString();
        }

        return now()->toAtomString();
    }
}

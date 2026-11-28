<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Product;
use App\Services\SellerProducts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Private reads only; views receive no Eloquent models or unapproved business fields. */
final class ProductController extends Controller
{
    public function __construct(private readonly SellerProducts $products) {}

    public function index(Request $request): View
    {
        $products = $this->products->ownPage($this->client($request), $request->query('page', 1));
        $products->through(fn (Product $product): array => $this->dto($product, $product->getAttribute('stock_quantity')));

        return view('seller.stage19.index', compact('products'));
    }

    public function show(Request $request, mixed $id): View
    {
        $owned = $this->products->own($this->client($request), $id);

        return view('seller.stage19.show', [
            'product' => $this->dto($owned['product'], $owned['ownership']->getAttribute('stock_quantity')),
        ]);
    }

    private function dto(Product $product, mixed $quantity): array
    {
        $locale = app()->getLocale() === 'fr' ? 'fr' : 'en';

        return [
            'id' => (int) $product->getKey(),
            'name' => (string) ($product->getAttribute('designation_'.$locale) ?? ''),
            'description' => (string) ($product->getAttribute('description_'.$locale) ?? ''),
            'stock_quantity' => (int) $quantity,
        ];
    }

    private function client(Request $request): Client
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client, 403);

        return $client;
    }
}

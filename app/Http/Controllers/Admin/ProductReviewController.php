<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminProductReview;
use App\Services\DraftProductMediaStore;
use App\Support\DraftProductInput;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProductReviewController extends Controller
{
    public function index(Request $request): View
    {
        $products = (new AdminProductReview)->page($request->user('admin'), $request->query('page', 1));
        $locale = app()->getLocale() === 'fr' ? 'fr' : 'en';
        $products->through(static fn ($row): array => ['id' => (int) $row->getKey(), 'name' => (string) $row->getAttribute('designation_'.$locale),
            'status' => (string) $row->getAttribute('etat_pub'), 'price_fcfa' => DraftProductInput::price($row->getAttribute('prix')),
            'stock_quantity' => (int) $row->getAttribute('stock_quantity'), 'store_id' => (int) $row->getAttribute('seller_store_profile_id'),
            'store_name' => (string) $row->getAttribute('store_name'), 'client_id' => (int) $row->getAttribute('client_id')]);

        return view('auth.stage16.admin.products.index', ['products' => $products, 'administrator' => $request->user('admin'), 'adminPage' => 'products']);
    }

    public function show(Request $request, mixed $id): View
    {
        $review = new AdminProductReview;
        $owned = $review->product($request->user('admin'), $id);
        $product = $owned['product']->only(['id', 'designation_en', 'designation_fr', 'description_en', 'description_fr', 'categorie_id', 'etat_pub']);
        $product['price_fcfa'] = DraftProductInput::price($owned['product']->getAttribute('prix'));
        $product['stock_quantity'] = (int) $owned['ownership']->getAttribute('stock_quantity');
        $owner = (array) $owned['owner'];
        $history = $review->history($request->user('admin'), (int) $product['id'], $request->query('history_page', 1))
            ->through(static fn ($row): array => $row->only(['id', 'actor_client_id', 'quantity_before', 'delta', 'quantity_after', 'reason', 'created_at']));

        return view('auth.stage16.admin.products.show', ['product' => $product, 'owner' => $owner, 'history' => $history,
            'images' => (new DraftProductMediaStore)->listing($request->user('admin'), (int) $product['id']), 'administrator' => $request->user('admin'), 'adminPage' => 'products']);
    }

    public function image(Request $request, mixed $id, mixed $media): StreamedResponse
    {
        $owned = (new AdminProductReview)->product($request->user('admin'), $id);

        return (new DraftProductMediaStore)->response($request->user('admin'), (int) $owned['product']->getKey(), $media);
    }
}

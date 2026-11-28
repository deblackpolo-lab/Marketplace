<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Product;
use App\Models\SellerProduct;
use App\Policies\ProductPolicy;
use App\Services\AdminProductReview;
use App\Services\DraftProductMediaStore;
use App\Services\ProductInventory;
use App\Services\SellerDraftProducts;
use App\Support\DraftProductInput;
use App\Services\SellerProducts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Private owned reads and explicitly gated draft operations. No lifecycle/publication action. */
final class ProductController extends Controller
{
    public function __construct(private readonly SellerProducts $products) {}

    public function index(Request $request): View
    {
        $products = $this->products->ownPage($this->client($request), $request->query('page', 1));
        $products->through(fn (Product $product): array => $this->dto($product, $product->getAttribute('stock_quantity')));

        $data = compact('products');
        if (ProductPolicy::draftsEnabled()) {
            $data += ['draftsAvailable' => true,
                'categories' => array_column((new SellerDraftProducts)->categories($this->client($request)), 'name', 'id')];
        }

        return view('seller.stage19.index', $data);
    }

    public function show(Request $request, mixed $id): View
    {
        $owned = $this->products->own($this->client($request), $id);

        $data = [
            'product' => $this->dto($owned['product'], $owned['ownership']->getAttribute('stock_quantity')),
        ];
        if (ProductPolicy::draftsEnabled()) {
            $data['product'] = $this->dto($owned['product'], $owned['ownership']->getAttribute('stock_quantity'), $owned['ownership']);
            $data['images'] = (new DraftProductMediaStore)->listing($owned['client'], (int) $owned['product']->getKey());
            $data['history'] = $this->history($owned['product'], $request);
            $data['draftsAvailable'] = true;
            $data['canAdjustStock'] = ProductPolicy::stockAuthority($owned['client']) && $data['product']['can_edit'];
        }

        return view('seller.stage19.show', $data);
    }

    public function create(Request $request): View
    {
        return view('seller.stage19.form', ['product' => null, 'categories' => (new SellerDraftProducts)->categories($this->client($request))]);
    }

    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        $product = (new SellerDraftProducts)->create($this->client($request), $request->except('_token'));

        return redirect()->route('seller.products.show', ['id' => $product->getKey()])->with('status', __('draftproducts.saved'));
    }

    public function edit(Request $request, mixed $id): View
    {
        (new SellerDraftProducts)->authorizeCreate($this->client($request));
        $owned = $this->products->own($this->client($request), $id);
        abort_unless((new ProductPolicy)->update($owned['client'], $owned['product'], $owned['ownership'], $owned['profile'], $owned['application']), 403);

        return view('seller.stage19.form', ['product' => $this->dto($owned['product'], $owned['ownership']->getAttribute('stock_quantity'), $owned['ownership']),
            'categories' => (new SellerDraftProducts)->categories($this->client($request))]);
    }

    public function update(Request $request, mixed $id): \Illuminate\Http\RedirectResponse
    {
        (new SellerDraftProducts)->update($this->client($request), $id, $request->except('_token'));

        return redirect()->route('seller.products.show', ['id' => $id])->with('status', __('draftproducts.saved'));
    }

    public function upload(Request $request, mixed $id): \Illuminate\Http\RedirectResponse
    {
        (new DraftProductMediaStore)->add($this->client($request), $id, $request->except('_token'));

        return redirect()->route('seller.products.show', ['id' => $id])->with('status', __('draftproducts.image_saved'));
    }

    public function removeImage(Request $request, mixed $id, mixed $media): \Illuminate\Http\RedirectResponse
    {
        (new DraftProductMediaStore)->remove($this->client($request), $id, $media, $request->except('_token'));

        return redirect()->route('seller.products.show', ['id' => $id])->with('status', __('draftproducts.image_removed'));
    }

    public function image(Request $request, mixed $id, mixed $media): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        (new SellerDraftProducts)->authorizeCreate($this->client($request));
        $owned = $this->products->own($this->client($request), $id);

        return (new DraftProductMediaStore)->response($owned['client'], (int) $owned['product']->getKey(), $media);
    }

    public function stock(Request $request, mixed $id): \Illuminate\Http\RedirectResponse
    {
        $input = $request->except('_token');
        DraftProductInput::only($input, ['delta', 'reason', 'idempotency_key']);
        try { (new ProductInventory)->adjust($this->client($request), $id, $input, true); }
        catch (\Illuminate\Validation\ValidationException $error) {
            $messages = [];
            foreach ($error->errors() as $field => $unused) { $messages[$field] = [__('draftproducts.invalid_stock_'.$field)]; }
            throw \Illuminate\Validation\ValidationException::withMessages($messages);
        }

        return redirect()->route('seller.products.show', ['id' => $id])->with('status', __('draftproducts.stock_saved'));
    }

    private function history(Product $product, Request $request): \Illuminate\Contracts\Pagination\Paginator
    {
        return (new AdminProductReview)->history($this->client($request), (int) $product->getKey(), $request->query('history_page', 1))
            ->through(static fn ($row): array => $row->only(['id', 'actor_client_id', 'quantity_before', 'delta', 'quantity_after', 'reason', 'created_at']));
    }

    private function dto(Product $product, mixed $quantity, ?SellerProduct $ownership = null): array
    {
        $locale = app()->getLocale() === 'fr' ? 'fr' : 'en';

        $data = [
            'id' => (int) $product->getKey(),
            'name' => (string) ($product->getAttribute('designation_'.$locale) ?? ''),
            'description' => (string) ($product->getAttribute('description_'.$locale) ?? ''),
            'stock_quantity' => (int) $quantity,
        ];
        if (ProductPolicy::draftsEnabled()) {
            $revision = $ownership?->getAttribute('draft_revision') ?? $product->getAttribute('draft_revision');
            $sidecar = $ownership ?? (new SellerProduct)->setRawAttributes(['draft_revision' => $revision]);
            $data += ['designation_en' => (string) $product->getAttribute('designation_en'),
                'designation_fr' => (string) $product->getAttribute('designation_fr'),
                'description_en' => (string) $product->getAttribute('description_en'),
                'description_fr' => (string) $product->getAttribute('description_fr'),
                'price_fcfa' => DraftProductInput::price($product->getAttribute('prix')),
                'category_id' => $product->getAttribute('categorie_id'), 'revision' => $revision,
                'can_edit' => ProductPolicy::editableDraft($product, $sidecar)];
        }

        return $data;
    }

    private function client(Request $request): Client
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client, 403);

        return $client;
    }
}

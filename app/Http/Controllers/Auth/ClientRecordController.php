<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Order;
use App\Policies\ClientPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class ClientRecordController extends Controller
{
    /** Read-only presentation; no additional resource or mutation permission. */
    public function page(Request $request): View
    {
        $page = $request->route('account_page');
        abort_unless(in_array($page, ['wishlist', 'addresses', 'password', 'notifications', 'support'], true), 404);
        $client = $this->client($request);

        return view('auth.stage16.customer.page', compact('page', 'client'));
    }

    public function profile(Request $request): View
    {
        $client = $this->client($request);

        return view('detail_compte', [
            'client' => $client,
            'idcli' => ClientPolicy::identifier($client->getAttributes()['id']),
        ]);
    }

    public function orders(Request $request): View
    {
        $client = $this->client($request);
        Gate::forUser($client)->authorize('viewAny', Order::class);
        $idcli = ClientPolicy::identifier($client->getAttributes()['id']);
        $cmde = Order::query()->where('client_id', $idcli)->orderByDesc('id')->get();

        return view('client_commande', compact('cmde', 'idcli', 'client'));
    }

    public function order(Request $request, mixed $id): View
    {
        $idcmde = ClientPolicy::identifier($id);
        abort_if($idcmde === null, 404);
        $client = $this->client($request);
        $idcli = ClientPolicy::identifier($client->getAttributes()['id']);

        // A foreign/nonexistent order must fail before any line or product read.
        $order = Order::query()->where('client_id', $idcli)->whereKey($idcmde)->firstOrFail();
        Gate::forUser($client)->authorize('view', $order);

        $deta = DB::table('ligne_commande')
            ->where('commande_id', $idcmde)
            ->where('client_id', $idcli)
            ->orderBy('id')
            ->get();
        $tot = $deta->sum('somligne');

        $lang = app()->getLocale();
        abort_unless(in_array($lang, ['en', 'fr'], true), 404);
        $productIds = $deta->map(static fn (object $line): ?string => ClientPolicy::identifier($line->produit_id))
            ->filter()->unique()->values()->all();
        $productsById = $productIds === [] ? collect() : DB::table('produit')
            ->select('id', "designation_{$lang} as designation", 'prix')
            ->whereIn('id', $productIds)
            ->get()->keyBy('id');

        // Current product labels/prices preserve the legacy display, not an invoice.
        return view('commande_details_client', compact('deta', 'idcmde', 'idcli', 'tot', 'productsById', 'client', 'order'));
    }

    private function client(Request $request): Client
    {
        $client = $request->user('client');
        abort_unless($client instanceof Client, 403);
        Gate::forUser($client)->authorize('view', $client);

        return $client;
    }
}

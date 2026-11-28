<aside class="sm-account-sidebar">
    <div class="sm-account-profile"><span>@include('auth.stage16.storefront.icon',['name'=>'user'])</span><div><strong>{{ isset($client) ? trim($client->prenom.' '.$client->nom) : __('homepage.account') }}</strong>@if(isset($client))<small>{{ $client->email }}</small>@endif<a href="{{ route('detail_compte') }}">{{ __('storefront.profile') }}</a></div></div>
    <nav aria-label="{{ __('storefront.account_access') }}">
        @foreach([
            'auth.account'=>['grid','dashboard'],
            'client_commande'=>['box','my_orders'],
            'auth.customer.wishlist'=>['heart','my_wishlist'],
            'auth.customer.addresses'=>['home','addresses'],
            'detail_compte'=>['user','my_profile'],
            'auth.customer.password'=>['lock','change_password'],
            'auth.customer.notifications'=>['bell','notifications'],
            'auth.customer.support'=>['mail','get_support'],
        ] as $route=>$link)
            <a href="{{ route($route) }}" @if(request()->routeIs($route) || ($route==='client_commande' && request()->routeIs('detail_commande_client'))) aria-current="page" @endif>@include('auth.stage16.storefront.icon',['name'=>$link[0]]) {{ __($link[1]==='change_password'||$link[1]==='get_support' ? 'customerpages.'.$link[1] : 'storefront.'.$link[1]) }}</a>
        @endforeach
        <form action="{{ route('Deconnexion_client') }}" method="post">@csrf<button type="submit">@include('auth.stage16.storefront.icon',['name'=>'logout']) {{ __('storefront.logout') }}</button></form>
    </nav>
</aside>

@php($accountTitle=__('storefront.my_orders'))
@extends('auth.stage16.customer.layout')
@section('account-content')
<section class="sm-panel ca-panel">
    <header class="ca-heading"><span class="ca-heading-icon">@include('auth.stage16.storefront.icon',['name'=>'box'])</span><div><h1>{{ __('storefront.my_orders') }}</h1><p>{{ __('storefront.orders_read_only') }}</p></div></header>
    @if($cmde->isEmpty())
        @include('auth.stage16.customer.state',['icon'=>'box','title'=>__('storefront.no_orders'),'text'=>__('customerpages.orders_empty')])
    @else
    <div class="sm-table-scroll" tabindex="0" role="region" aria-label="{{ __('storefront.my_orders') }}"><table class="sm-data-table ca-orders"><thead><tr>@foreach(['order','date','status','total','action'] as $field)<th scope="col">{{ __('storefront.'.$field) }}</th>@endforeach</tr></thead><tbody>
    @forelse($cmde as $order)
        <tr><td><a class="ca-order-link" href="{{ route('detail_commande_client',['id'=>$order->id]) }}">{{ $order->reference ?: __('customerpages.order_reference',['id'=>$order->id]) }}</a></td><td>{{ $order->datecmde ?: '—' }}</td><td><span class="sm-neutral-status">{{ $order->etat ?: '—' }}</span>@if(filled($order->etat1)) <span class="sm-neutral-status">{{ $order->etat1 }}</span>@endif</td><td class="ca-amount">{{ $order->montant === null ? '—' : $order->montant.' FCFA' }}</td><td><a class="sm-button sm-button-outline" href="{{ route('detail_commande_client',['id'=>$order->id]) }}">{{ __('storefront.view_details') }}</a></td></tr>
    @empty
        <tr><td colspan="5">@include('auth.stage16.customer.state',['icon'=>'box','title'=>__('storefront.no_orders'),'text'=>__('customerpages.orders_empty')])</td></tr>
    @endforelse
    </tbody></table></div>
    @endif
    <p class="ca-footnote">{{ __('customerpages.recorded_totals') }}</p>
</section>
@endsection

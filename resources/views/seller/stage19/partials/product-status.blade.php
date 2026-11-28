@php
    $stateLabel=$statusValue==='Non publié'?'draft':($statusValue==='Publié'?'published':'read_only');
@endphp
<span class="dp-state dp-state-{{ $stateLabel }}">@include('auth.stage16.storefront.icon',['name'=>$stateLabel==='read_only'?'lock':'document']) {{ __('draftproducts.'.$stateLabel) }}</span>

@if($catalogue && method_exists($catalogue, 'hasPages') && $catalogue->hasPages())
@php
    $pageLinks=[];
    if($catalogue->previousPageUrl()) $pageLinks[]=['page'=>$catalogue->currentPage()-1,'icon'=>'chevron-left','label'=>__('storefront.previous'),'rel'=>'prev'];
    foreach(range(max(1,$catalogue->currentPage()-2),min($catalogue->lastPage(),$catalogue->currentPage()+2)) as $number) $pageLinks[]=['page'=>$number,'label'=>(string)$number];
    if($catalogue->currentPage()+2 < $catalogue->lastPage()) { $pageLinks[]=['ellipsis'=>true]; $pageLinks[]=['page'=>$catalogue->lastPage(),'label'=>(string)$catalogue->lastPage()]; }
    if($catalogue->nextPageUrl()) $pageLinks[]=['page'=>$catalogue->currentPage()+1,'icon'=>'chevron-right','label'=>__('storefront.next'),'rel'=>'next'];
@endphp
<nav class="sm-pagination" aria-label="{{ __('storefront.pagination') }}">
@foreach($pageLinks as $link)
    @if($link['ellipsis'] ?? false)<span>…</span>
    @elseif(request()->isMethod('post'))
        <form action="{{ $catalogue->url($link['page']) }}" method="post">@csrf
            @if(request()->routeIs('searchPost'))<input type="hidden" name="rech" value="{{ $rech }}">@endif
            @if(request()->routeIs('articles-par-categorie'))<input type="hidden" name="categ" value="{{ $categ }}">@endif
            <button type="submit" aria-label="{{ $link['label'] }}" @if($link['page']===$catalogue->currentPage()) aria-current="page" @endif>@if(isset($link['icon']))@include('homepage.icon',['name'=>$link['icon']])@else{{ $link['label'] }}@endif</button>
        </form>
    @else
        <a href="{{ $catalogue->url($link['page']) }}" aria-label="{{ $link['label'] }}" @if(isset($link['rel'])) rel="{{ $link['rel'] }}" @endif @if($link['page']===$catalogue->currentPage()) aria-current="page" @endif>@if(isset($link['icon']))@include('homepage.icon',['name'=>$link['icon']])@else{{ $link['label'] }}@endif</a>
    @endif
@endforeach
</nav>
@endif

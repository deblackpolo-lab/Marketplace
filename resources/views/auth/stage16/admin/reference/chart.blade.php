@php $chartTabs=in_array($panel['title'],['revenue_trend','order_trend'],true)?['revenue','orders','customers']:['revenue']; @endphp
<div data-ad-chart-group>
@if(count($chartTabs)>1)<div class="ad-chart-tabs" role="tablist" aria-label="{{ __('adminpages.'.$panel['title']) }}">@foreach($chartTabs as $mode)<button type="button" role="tab" data-ad-chart-tab aria-selected="{{ $loop->first?'true':'false' }}" tabindex="{{ $loop->first?'0':'-1' }}" aria-controls="ad-plot-{{ $panel['title'] }}-{{ $mode }}" id="ad-tab-{{ $panel['title'] }}-{{ $mode }}" @disabled(!$adDemo)>{{ __('adminpages.'.$mode) }}</button>@endforeach</div>@endif
@foreach($chartTabs as $chartMode)<div id="ad-plot-{{ $panel['title'] }}-{{ $chartMode }}" @if(count($chartTabs)>1) role="tabpanel" aria-labelledby="ad-tab-{{ $panel['title'] }}-{{ $chartMode }}" @endif @unless($loop->first) hidden @endunless>@include('auth.stage16.admin.reference.chart-plot')</div>@endforeach
</div>

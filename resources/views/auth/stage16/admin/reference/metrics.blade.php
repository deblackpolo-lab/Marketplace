<div class="ds-metrics ad-metrics">@foreach($spec['metrics']??[] as $metric)
@php $metricValue=$adDemo?($adData['metrics'][$loop->index]??null):null; $metricText=$metricValue===null?'—':($metric['kind']==='money'?$adMoney($metricValue):($metric['kind']==='rating'?$metricValue.' / 5':($metric['kind']==='percent'?$metricValue.'%':($metric['kind']==='text'?__('adminpages.'.$metricValue):$adNumber($metricValue))))); @endphp
<section class="ds-metric"><span class="ds-metric-icon">@include('auth.stage16.storefront.icon',['name'=>$metric['icon']])</span><div><h2>{{ __('adminpages.'.$metric['key']) }}</h2><strong>{{ $metricText }}</strong><small>{{ __('adminpages.'.($metricValue===null?'unknown':'sample')) }}</small></div></section>
@endforeach</div>

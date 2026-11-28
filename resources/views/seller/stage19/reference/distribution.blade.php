@php($ringTotal=array_sum(array_column($segments,1)))
<div class="sr-distribution">
<svg viewBox="0 0 160 160" role="img" aria-label="{{ __('sellerreference.'.($refDemo?'sample_chart':'no_feed')) }}"><circle cx="80" cy="80" r="58" fill="none" stroke="#e5eaf3" stroke-width="20"/>
@if($refDemo)@php($ringOffset=0)@foreach($segments as $segment)@php($share=$segment[1]*100/max($ringTotal,1))<circle cx="80" cy="80" r="58" pathLength="100" fill="none" class="sr-series-{{ $loop->index }}" stroke-width="20" stroke-dasharray="{{ $share }} {{ 100-$share }}" stroke-dashoffset="{{ -$ringOffset }}" transform="rotate(-90 80 80)"/>@php($ringOffset+=$share)@endforeach @endif
<text x="80" y="80" text-anchor="middle" class="sr-ring-value">{{ $refDemo?$refNumber($ringTotal):'—' }}</text><text x="80" y="99" text-anchor="middle">{{ $ringUnit??'FCFA' }}</text></svg>
<ul>@foreach($segments as $segment)<li><span class="sr-dot sr-series-{{ $loop->index }}"></span><span>{{ __('sellerreference.'.$segment[0]) }}</span><strong>{{ $refDemo?$refNumber($segment[1]):'—' }}@if($refDemo)<small>{{ number_format($segment[1]*100/max($ringTotal,1),1) }}%</small>@endif</strong></li>@endforeach</ul>
</div>

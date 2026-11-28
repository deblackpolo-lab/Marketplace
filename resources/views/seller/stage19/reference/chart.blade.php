@php
    $plot=$refDemo?($chartValues??$refData['series']??[]):[];
    $floor=$chartFloor??0;$ceiling=$chartCeiling??300000;
    $points=[];foreach($plot as $index=>$value){$points[]=(52+$index*548/max(count($plot)-1,1)).','.round(182-($value-$floor)*156/max($ceiling-$floor,1),2);}
    $line=implode(' ',$points);$area=$points?'M'.implode(' L',$points).' L600,182 L52,182 Z':'';
@endphp
<div class="sr-chart">
<svg viewBox="0 0 620 220" role="img" aria-label="{{ __('sellerreference.'.($refDemo?'sample_chart':'no_feed')) }}">
<defs><linearGradient id="{{ $chartId }}-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1767ff" stop-opacity=".25"/><stop offset="1" stop-color="#1767ff" stop-opacity=".025"/></linearGradient></defs>
@for($i=0;$i<5;$i++)<line x1="52" y1="{{ 26+$i*39 }}" x2="600" y2="{{ 26+$i*39 }}" class="sr-chart-grid"/><text x="45" y="{{ 30+$i*39 }}" text-anchor="end">{{ $refDemo?($chartRating??false?number_format(($ceiling-($ceiling-$floor)*$i/4)/10,1):$refNumber($ceiling-($ceiling-$floor)*$i/4)):'—' }}</text>@endfor
@if($plot)<path d="{{ $area }}" fill="url(#{{ $chartId }}-fill)"/><polyline points="{{ $line }}" class="sr-chart-line"/>@foreach($points as $point)@php([$cx,$cy]=explode(',',$point))<circle cx="{{ $cx }}" cy="{{ $cy }}" r="3.5" class="sr-chart-point"/>@endforeach @else<text x="325" y="108" text-anchor="middle" class="sr-chart-empty">{{ __('sellerreference.no_feed') }}</text>@endif
@foreach($refLocale==='fr'?['27 oct.','02 nov.','08 nov.','14 nov.','20 nov.','26 nov.']:['Oct 27','Nov 02','Nov 08','Nov 14','Nov 20','Nov 26'] as $date)<text x="{{ 52+$loop->index*109.6 }}" y="208" text-anchor="middle">{{ $date }}</text>@endforeach
</svg><p class="sr-chart-caption">{{ $refDemo?__('sellerreference.sample_chart'):__('sellerreference.no_feed') }}@if(!($chartRating??false)) · {{ $chartUnit??'FCFA' }}@endif</p>
</div>

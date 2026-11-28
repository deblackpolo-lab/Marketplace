@php
    $refRows=$refDemo?($refData[$tableKey]??[]):[];
    $moneyColumns=['amount','fees','net_amount','revenue'];
    $tableStates=array_values(array_unique(array_column($refRows,'status')));
@endphp
<div class="sr-list" data-sr-list="{{ $tableKey }}">
@if($filterable??true)
<div class="sr-filters"><label class="sr-search">@include('auth.stage16.storefront.icon',['name'=>'search'])<input type="search" data-sr-search aria-label="{{ __('sellerreference.search') }}" placeholder="{{ __('sellerreference.search') }}" @disabled(!$refDemo)></label>
@if($tableStates)<select data-sr-status aria-label="{{ __('sellerreference.status') }}"><option value="all">{{ __('sellerreference.all_status') }}</option>@foreach($tableStates as $state)<option value="{{ $state }}">{{ __('sellerreference.status_'.$state) }}</option>@endforeach</select>@endif
@if($tableKey==='reviews')<select data-sr-rating aria-label="{{ __('sellerreference.rating') }}"><option value="all">{{ __('sellerreference.all_ratings') }}</option>@foreach([5,4,3,2,1] as $rating)<option value="{{ $rating }}">{{ $rating }} / 5</option>@endforeach</select>@endif
<select data-sr-sort aria-label="{{ __('sellerreference.newest') }}" @disabled(!$refDemo)><option value="newest">{{ __('sellerreference.newest') }}</option><option value="name">{{ __('sellerreference.name_sort') }}</option><option value="amount">{{ __('sellerreference.amount_sort') }}</option></select></div>
@endif
<div class="ds-table-scroll sr-table-scroll" tabindex="0" role="region" aria-label="{{ __('sellerreference.'.$tableTitle) }}"><table class="sr-data-table"><thead><tr>@foreach($columns as $column)<th>{{ __('sellerreference.'.($tableKey==='categories'&&$column==='region'?'category':$column)) }}</th>@endforeach @if($rowActions??true)<th>{{ __('sellerreference.actions') }}</th>@endif</tr></thead><tbody>
@foreach($refRows as $row)<tr data-sr-row data-sr-order="{{ $loop->index }}" data-sr-name="{{ $row['name']??$row['reference']??$row['campaign']??'' }}" data-sr-status="{{ $row['status']??'' }}" data-sr-rating="{{ $row['rating']??'' }}" data-sr-amount="{{ $row['amount']??$row['revenue']??0 }}">
@foreach($columns as $column)<td>
@if($column==='product')<div class="sr-product">@if(!empty($row['image']))<img src="{{ $row['image'] }}" alt="{{ $row['product'] }}" width="42" height="42">@endif<strong>{{ $row['product'] }}</strong></div>
@elseif($column==='customer')<div class="sr-person"><span>{{ $row['initials']??'EX' }}</span><div><strong>{{ $row['customer'] }}</strong><small>{{ $row['reference']??'' }}</small></div></div>
@elseif($column==='status')<span class="sr-badge sr-status-{{ $row['status'] }}">{{ __('sellerreference.status_'.$row['status']) }}</span>
@elseif($column==='rating')<span class="sr-stars" aria-label="{{ $row['rating'] }} / 5">@for($star=1;$star<=5;$star++)<span class="{{ $star>$row['rating']?'sr-star-empty':'' }}">@include('auth.stage16.storefront.icon',['name'=>'star'])</span>@endfor</span>
@elseif($column==='usage')<strong>{{ $row['used'] }} / {{ $row['limit'] }}</strong><progress value="{{ $row['used'] }}" max="{{ $row['limit'] }}">{{ $row['used'] }}</progress>
@elseif($column==='share')<strong>{{ $row['share'] }}%</strong><progress value="{{ $row['share'] }}" max="100">{{ $row['share'] }}%</progress>
@elseif(in_array($column,$moneyColumns,true))<strong>{{ $refMoney($row[$column]??null) }}</strong>
@elseif($column==='growth')<span class="sr-growth">+{{ $row['growth'] }}%</span>
@elseif($column==='type' && isset($row['type_key']))<span class="sr-soft-badge">{{ __('sellerreference.'.$row['type_key']) }}</span>
@elseif($column==='region' && isset($row['region_key'])){{ __('sellerreference.'.$row['region_key']) }}
@else{{ $row[$column]??'—' }}@endif
</td>@endforeach
@if($rowActions??true)<td><button type="button" class="ds-button sr-row-action" disabled title="{{ __('sellerreference.unavailable_action') }}">@include('auth.stage16.storefront.icon',['name'=>'eye']) {{ __('sellerreference.'.($tableKey==='reviews'?'reply':'view')) }}</button></td>@endif
</tr>@endforeach
@if(!$refRows)<tr><td colspan="{{ count($columns)+(($rowActions??true)?1:0) }}"><div class="sr-no-feed">@include('auth.stage16.storefront.icon',['name'=>'lock'])<p>{{ __('sellerreference.no_feed') }}</p></div></td></tr>@endif
</tbody></table></div>
<p class="sr-no-match" data-sr-empty hidden>{{ __('sellerreference.nothing_found') }}</p>
@if($refDemo && ($filterable??true))<div class="sr-table-footer"><span data-sr-count></span><nav data-sr-pagination aria-label="{{ __('sellerreference.'.$tableTitle) }}"></nav></div>@endif
</div>

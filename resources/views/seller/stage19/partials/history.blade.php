<section class="ds-card dp-panel dp-history" id="draft-history" @if($historyPanel??false) data-dp-panel @endif>
<div class="dp-panel-heading"><div><h2>{{ __('draftproducts.stock') }}</h2><p>{{ __('draftproducts.history_help') }}</p></div></div>
<div class="ds-table-scroll" tabindex="0" role="region" aria-label="{{ __('draftproducts.stock') }}"><table class="ds-table dp-history-table"><thead><tr><th>{{ __('draftproducts.time') }}</th><th>{{ __('draftproducts.history_account') }}</th><th>{{ __('draftproducts.before') }}</th><th>{{ __('draftproducts.delta') }}</th><th>{{ __('draftproducts.after') }}</th><th>{{ __('draftproducts.reason') }}</th></tr></thead><tbody>
@forelse($history as $movement)
<tr><td><time>{{ $movement['created_at'] }}</time>@if(isset($movement['id']))<small>{{ __('draftproducts.history_record',['id'=>$movement['id']]) }}</small>@endif</td><td>{{ __('draftproducts.account_reference',['id'=>$movement['actor_client_id']]) }}</td><td class="dp-quantity">{{ $movement['quantity_before'] }}</td><td><span class="dp-adjustment {{ (int)$movement['delta']>0?'dp-positive':'dp-negative' }}" title="{{ __((int)$movement['delta']>0?'draftproducts.stock_added':'draftproducts.stock_removed') }}">{{ (int)$movement['delta']>0?'+':'' }}{{ $movement['delta'] }}</span></td><td class="dp-quantity"><strong>{{ $movement['quantity_after'] }}</strong></td><td class="dp-history-reason">{{ $movement['reason'] }}</td></tr>
@empty
<tr><td colspan="6"><p class="dp-empty-state">{{ __('draftproducts.no_history') }}</p></td></tr>
@endforelse
</tbody></table></div>
@if($history->hasPages())
<nav class="dp-actions dp-pagination" aria-label="{{ __('draftproducts.stock') }}">
@if($history->previousPageUrl())<a class="ds-button" href="{{ $history->previousPageUrl() }}">{{ __('sellerstage19.previous_page') }}</a>@endif
@if($history->nextPageUrl())<a class="ds-button" href="{{ $history->nextPageUrl() }}">{{ __('sellerstage19.next_page') }}</a>@endif
</nav>
@endif
</section>

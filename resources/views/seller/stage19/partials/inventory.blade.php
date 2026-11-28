<section class="ds-card dp-panel" id="draft-inventory" data-dp-panel>
    <div class="dp-panel-heading"><div><h2>{{ __('draftproducts.inventory') }}</h2><p>{{ __('draftproducts.inventory_help') }}</p></div></div>
    <div class="dp-inventory-layout">
        <div class="dp-stock-summary"><span>{{ __('draftproducts.current_stock') }}</span><strong data-dp-current>{{ $product['stock_quantity'] }}</strong><small>{{ __('draftproducts.units') }}</small></div>
        <div>
        @if($product['can_edit'] && $canAdjustStock)
        <form class="dp-form" method="post" action="{{ route('seller.products.stock',['id'=>$product['id']]) }}" data-dp-stock data-current-stock="{{ $product['stock_quantity'] }}">
            @csrf<input type="hidden" name="idempotency_key" value="{{ old('idempotency_key',(string)Illuminate\Support\Str::uuid()) }}">
            <div class="dp-adjustment-guide"><p><strong>+</strong> {{ __('draftproducts.add_stock_help') }}</p><p><strong>−</strong> {{ __('draftproducts.remove_stock_help') }}</p></div>
            <label class="dp-field" for="delta">{{ __('draftproducts.delta') }}<input id="delta" name="delta" type="text" inputmode="text" pattern="-?[1-9][0-9]{0,9}" maxlength="11" value="{{ old('delta') }}" placeholder="{{ __('draftproducts.delta_placeholder') }}" aria-describedby="delta-error" required></label>
            <div id="delta-error">@error('delta')<p class="dp-field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div class="dp-projection" data-dp-projection hidden><span>{{ __('draftproducts.projected_stock') }}</span><output for="delta" data-dp-projected aria-live="polite" data-empty="{{ __('draftproducts.projection_empty') }}" data-invalid="{{ __('draftproducts.projection_invalid') }}" data-negative="{{ __('draftproducts.projection_negative') }}" data-limit="{{ __('draftproducts.projection_limit') }}">—</output><small>{{ __('draftproducts.projection_help') }}</small></div>
            <label class="dp-field" for="reason">{{ __('draftproducts.reason') }}<input id="reason" name="reason" maxlength="500" value="{{ old('reason') }}" placeholder="{{ __('draftproducts.reason_placeholder') }}" aria-describedby="reason-help reason-error" required><small id="reason-help">{{ __('draftproducts.reason_help') }}</small></label>
            <div id="reason-error">@error('reason')<p class="dp-field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div class="dp-form-actions"><button class="ds-button ds-button-primary" type="submit">{{ __('draftproducts.record_adjustment') }}</button><a class="ds-button" href="#draft-history">{{ __('draftproducts.history') }}</a></div>
        </form>
        @else
            <p class="dp-panel-note">{{ __('draftproducts.stock_unavailable') }}</p>
        @endif
        </div>
    </div>
</section>

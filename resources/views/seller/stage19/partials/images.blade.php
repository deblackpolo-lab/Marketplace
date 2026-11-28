<section class="ds-card dp-panel" id="draft-images" data-dp-panel>
    <div class="dp-panel-heading"><div><h2>{{ __('draftproducts.images') }}</h2><p>{{ __('draftproducts.images_help') }}</p></div><span class="dp-private-label">@include('auth.stage16.storefront.icon',['name'=>'lock']) {{ __('draftproducts.draft') }}</span></div>
    <p class="dp-panel-note">{{ __('draftproducts.private_images_note') }}</p>
    <div class="dp-media-grid">
    @forelse($images as $image)
        <figure class="dp-media-item">
            <a class="dp-media-preview" href="{{ route('seller.products.images.show',['id'=>$product['id'],'media'=>$image['id']]) }}"><img src="{{ route('seller.products.images.show',['id'=>$product['id'],'media'=>$image['id']]) }}" alt="{{ $product['name'] }} — {{ __('draftproducts.image_number',['number'=>$loop->iteration]) }}" width="{{ $image['width'] }}" height="{{ $image['height'] }}"></a>
            <figcaption><strong>{{ __('draftproducts.image_number',['number'=>$loop->iteration]) }}</strong><small>{{ __('draftproducts.image_dimensions',['width'=>$image['width'],'height'=>$image['height']]) }}</small>
            @if($product['can_edit'])
                <div class="dp-media-actions"><button class="ds-button" type="button" data-dp-replace="{{ $image['id'] }}">{{ __('draftproducts.replace_this_image') }}</button><form method="post" action="{{ route('seller.products.images.remove',['id'=>$product['id'],'media'=>$image['id']]) }}">@csrf<input type="hidden" name="revision" value="{{ $product['revision'] }}"><button class="ds-button dp-remove" type="submit">{{ __('draftproducts.remove') }}</button></form></div>
            @endif
            </figcaption>
        </figure>
    @empty
        <p class="dp-empty-state">@include('auth.stage16.storefront.icon',['name'=>'camera']) {{ __('draftproducts.no_images') }}</p>
    @endforelse
    </div>
    @if($product['can_edit'])
    <form class="dp-form dp-upload-form" method="post" enctype="multipart/form-data" action="{{ route('seller.products.images.store',['id'=>$product['id']]) }}" data-dp-upload>
        @csrf<input type="hidden" name="revision" value="{{ $product['revision'] }}">
        <div class="dp-section-heading"><h3>{{ __('draftproducts.upload_action') }}</h3><p>{{ __('draftproducts.upload_help') }}</p></div>
        <label class="dp-upload-area" for="image">@include('auth.stage16.storefront.icon',['name'=>'camera'])<strong>{{ __('draftproducts.choose_image') }}</strong><span id="image-help">{{ __('draftproducts.image_help') }}</span><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help image-error" aria-invalid="{{ $errors->has('image')?'true':'false' }}" required><small data-dp-file-name>{{ __('draftproducts.no_file_selected') }}</small></label>
        <div id="image-error">@error('image')<p class="dp-field-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="dp-upload-bottom"><label class="dp-field" for="replace_id">{{ __('draftproducts.upload_mode') }}<select id="replace_id" name="replace_id"><option value="">{{ __('draftproducts.add_image') }}</option>@foreach($images as $image)<option value="{{ $image['id'] }}">{{ __('draftproducts.replace_this_image') }} — {{ __('draftproducts.image_number',['number'=>$loop->iteration]) }}</option>@endforeach</select></label><button class="ds-button ds-button-primary" type="submit">{{ __('draftproducts.upload') }}</button></div>
    </form>
    @endif
</section>

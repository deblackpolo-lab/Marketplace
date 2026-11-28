@if(session('status'))<div class="dp-notice" role="status">{{ session('status') }}</div>
@endif
@if($errors->any())<div class="dp-notice" role="alert"><strong>{{ __('draftproducts.errors') }}</strong><ul>
@foreach($errors->all() as $message)<li>{{ $message }}</li>
@endforeach</ul></div>
@endif

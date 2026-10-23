*@extends('layout')
@section('title','Cart ')
@section('description','Message de confirmation')
@section('content')




   <div class="breadcrumb-area mb-50">
        <div class="container">
            <div class="row">
                <div class="col">
                    <div class="breadcrumb-container">
                        <ul>
                           <li><a href="{{route('accueil')}}"><i class="fa fa-home"></i> {{ __('messages.acc') }}</a></li>


                            <li class="active">{{ __('messages.mescon') }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>



	<div class="page-section section mb-50">
		<div class="container">


			<div class="row">
				<div class="col-12">

				<div class="container mt-5 text-center">
					<div class="alert alert-success">

					    @if( $mode =='Espèce' )

							<h2>🎉{{ __('messages.texm5') }}</h2>
							<p>{{ __('messages.texm1') }}</p>
							<p>{{ __('messages.texm4') }}</p>
							<a href="{{ route('accueil') }}" class="btn btn-primary mt-3">{{ __('messages.texm3') }}</a>


						@elseif(($mode =='Virement bancaire') || ($mode =='Zelle'))

							<h2>🎉{{ __('messages.texm') }}</h2>
							<p>{{ __('messages.texm1') }}</p>
							<p>{{ __('messages.texm4') }}</p>
							<a href="{{ route('accueil') }}" class="btn btn-primary mt-3">{{ __('messages.texm3') }}</a>
						@else

							<h2>🎉{{ __('messages.texm') }}</h2>
							<p>{{ __('messages.texm1') }}</p>
							<p>{{ __('messages.texm2') }}</p>
							<a href="{{ route('accueil') }}" class="btn btn-primary mt-3">{{ __('messages.texm3') }}</a>

						@endif


					</div>

				</div>

				</div>
			</div>
		</div>
	</div>



   @push('scripts')



    @endpush


@endsection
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
					<div class="alert alert-danger">

				<h2>Paiement échoué ❌</h2>
                <p>Votre paiement n’a pas pu être effectué. Veuillez réessayer.</p>

							<a href="{{ route('accueil') }}" class="btn btn-primary mt-3">{{ __('messages.texm3') }}</a>
					</div>

				</div>

				</div>
			</div>
		</div>
	</div>



   @push('scripts')



    @endpush


@endsection
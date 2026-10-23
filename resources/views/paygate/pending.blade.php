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
					<div class="alert alert-warning">

                   <h2>Paiement en attente ⏳</h2>
                <p>Un message de confirmation a été envoyé sur votre téléphone. Merci de confirmer le paiement.</p>

                 <p>Cette page va se rafraîchir automatiquement toutes les 5 secondes...</p>


					</div>

				</div>

				</div>
			</div>
		</div>
	</div>



   @push('scripts')
<script>
    setInterval(() => {
        fetch("{{ route('paygate.check', $txReference) }}")
            .then(res => res.json())
            .then(data => {

                if (data.status == 0 ) {
                    window.location.href = "/merci/" + data.commande_id;
                }

                else if(data.status == 2){



                }

                else if (data.status == 4 || data.status == 6 )  {
                    window.location.href = "{{ route('paygate.failed') }}";
                }
            });
    }, 5000);
</script>

    @endpush


@endsection
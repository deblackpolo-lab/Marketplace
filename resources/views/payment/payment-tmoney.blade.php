@extends('layout')

@section('title', 'Cart')
@section('description', 'Paiement Mixx By Yas')

@section('content')

<div class="breadcrumb-area mb-50">
    <div class="container">
        <div class="row">
            <div class="col">
                <div class="breadcrumb-container">
                    <ul>
                        <li><a href="{{route('accueil')}}"><i class="fa fa-home"></i> {{ __('messages.acc') }}</a></li>
                        <li><a href="{{route('cart')}}">{{ __('messages.pan') }}</a></li>
                        <li><a href="{{route('choose_payment',['id'=>$idcmde])}}">{{ __('messages.pm') }}</a></li>
                        <li class="active" >{{ __('messages.pap') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="single-product-content">
    <div class="container bg-white mb-50" style="max-width: 1100px !important;">
        @php
            $idcli = session('client')->id ?? null;
            $commande = DB::table('commande')->where('id', $idcmde)->first();
            $montant = $commande->montant ?? 0;
        @endphp


        <div class="row p-5">
            <!-- Colonne 1 : Montant -->
            <div class="col-12 col-md-6 pt-5">
                <div class="card custom-card p-4">
                    <img src="{{ asset('assets/images/mixx.jpg') }}" alt="Paiement" class="img-fluid" style="height: 150px !important;">
                </div>
            </div>

            <!-- Colonne 2 : Méthode de paiement -->
            <div class="col-12 col-md-6">
                <div class="card custom-card p-4">
                    <div class="login-form">
                         <form action="{{ route('paygatePost') }}" method="post" enctype="multipart/form-data">

						   @csrf

                            <div class="row">
                                <div class="col-md-12 col-12 mb-15">
                                    <label for="amount"> {{ __('messages.amo') }} (FCFA) : <font color="red">*</font></label>
                                    <input type="number" name="price" id="price" value="{{ $montant }}" required class="form-control" readonly>
                                       <input type="hidden" name="idclient" id="idclient" value="{{ $idcli }}">
                                    <input type="hidden" name="idcommande" id="idcommande" value="{{ $idcmde }}">
                                </div>

                                 <div class="col-md-12 col-12 mb-15">
                                    <label for="amount"> {{ __('messages.tel')  }} | Mixx By Yas : <font color="red">*</font></label>
                                    <input type="text" name="tel" id="tel"  required class="form-control" oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                                </div>

                                  <div class="col-md-12 col-12">

									<button type="submit" class="btn btn-primary" id="submit-button">
										<span id="button-text"> Continuer</span>
										<span id="spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
									</button>

                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

@push('scripts')


 <style>
    .card.custom-card {
        border: 2px solid lightblue; /* Bordure bleu ciel */
        box-shadow: 0 4px 12px rgba(173, 216, 230, 0.5); /* Ombre bleu ciel */
        border-radius: 8px;
        transition: all 0.3s ease;
    }

    /* Effet au survol de la carte */
    .card.custom-card:hover {
        box-shadow: 0 6px 18px rgba(173, 216, 230, 0.7);
        transform: translateY(-5px);
    }

    /* Assurer que les images soient bien dimensionnées */
    .card.custom-card img {
        max-width: 100%;
        height: auto;

    }

    @media (max-width: 767px) {
        .p-5 {
            padding: 2rem !important;
        }

        .col-12 {
            margin-bottom: 1rem;
        }
    }

  </style>


@endpush

@endsection

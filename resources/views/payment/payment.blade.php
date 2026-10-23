@extends('layout')
@section('title','Cart ')
@section('description','Cartes bancaires')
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
            $idcli =  session('client')->id;
            $montant = DB::table('commande')->where('id', $idcmde)->first()->montant;

        @endphp


        <div class="row p-5">

            <!-- Colonne 1 : Montant -->
            <div class="col-12 col-md-6 pt-5">
                <div class="card custom-card p-4">
                    <img src="{{ asset('assets/images/li.jpg') }}" alt="Paiement" class="img-fluid" style="object-fit: cover;">
                </div>
            </div>

            <!-- Colonne 2 : Méthode de paiement -->
            <div class="col-12 col-md-6">
			 <div class="card custom-card p-4">
				  <div class="login-form">
                        <form id="payment-form">

                            <div class="row">
                                <div class="col-md-12 col-12 mb-15">
                                    <label for="card-holder-name"> {{ __('messages.no') }} &  {{ __('messages.pnom') }} : <font color="red">*</font></label>
                                    <input type="text" id="card-holder-name" required class="form-control">
                                </div>

                                <div class="col-md-12 col-12 mb-15">
                                    <label for="email"> {{ __('messages.em') }} : <font color="red">*</font></label>
                                    <input type="email" id="email" required class="form-control">
                                    <input type="text" id="idclient" value="{{$idcli}}" class="form-control" hidden>
                                    <input type="text" id="idcommande" value="{{$idcmde}}"  class="form-control" hidden>
                                </div>

                                <div class="col-md-12 col-12 mb-15">
                                    <label for="amount"> {{ __('messages.amo') }} (FCFA) : <font color="red">*</font></label>
                                    <input type="number" id="amount" value="{{$montant}}" required class="form-control" readonly >
                                </div>

                                <div class="col-md-12 col-12 mb-15">
                                    <label> {{ __('messages.caba') }} : <font color="red">*</font></label>
                                    <div id="card-element" style="border: 1px solid #ccc; padding:15px;"></div>
                                    <div id="card-errors" style="color:red;"></div><br>
                                </div>

                                <div class="col-md-12 col-12 mb-15">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="useLocation">
                                    <label class="form-check-label" for="useLocation">
                                        {{ __('messages.pmlocat') }} <!-- Traduction possible -->
                                    </label>
                                </div>
                            </div>

                            <!-- Champs cachés pour latitude et longitude -->
                            <input type="hidden" id="latitude" name="latitude">
                            <input type="hidden" id="longitude" name="longitude">

                                <div class="col-md-12 col-12">

									<button type="submit" class="btn btn-primary" id="submit-button">
										<span id="button-text"> {{ __('messages.pay') }}</span>
										<span id="spinner" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
									</button>

                                </div>
                            </div>
                        </form>
                    </div>

                    </div>

            </div>

           <div id="paypal-button-container"></div>

            <!-- Section qui s'affiche uniquement pour le paiement hors ligne -->

        </div>
    </div>
</div>

@push('scripts')

<script src="https://js.stripe.com/v3/"></script>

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

<script>

    const stripe = Stripe("{{ config('services.stripe.key') }}");
    const elements = stripe.elements();
    const card = elements.create("card");
    card.mount("#card-element");

    // Gestion des erreurs de la carte
    card.on("change", function(event) {
        const displayError = document.getElementById("card-errors");
        displayError.textContent = event.error ? event.error.message : "";
    });

    let latitude = null;
    let longitude = null;

    const useLocationCheckbox = document.getElementById('useLocation');

    useLocationCheckbox.addEventListener('change', function() {
        if (this.checked) {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        latitude = position.coords.latitude;
                        longitude = position.coords.longitude;
                        document.getElementById('latitude').value = latitude;
                        document.getElementById('longitude').value = longitude;
                    },
                    function(error) {
                        console.warn("Erreur géolocalisation : ", error.message);
                        latitude = null;
                        longitude = null;
                        document.getElementById('latitude').value = null;
                        document.getElementById('longitude').value = null;
                    }
                );
            } else {
                console.warn("Géolocalisation non supportée par ce navigateur");
            }
        } else {
            latitude = null;
            longitude = null;
            document.getElementById('latitude').value = null;
            document.getElementById('longitude').value = null;
        }
    });


// Soumission du formulaire
const form = document.getElementById("payment-form");
form.addEventListener("submit", async function(event) {
    event.preventDefault();

    const submitButton = document.getElementById("submit-button");
    const buttonText = document.getElementById("button-text");
    const spinner = document.getElementById("spinner");

    submitButton.disabled = true;
    buttonText.textContent = "Veuillez patienter...";
    spinner.classList.remove("d-none");

    const amount = document.getElementById("amount").value;
    const name = document.getElementById("card-holder-name").value;
    const email = document.getElementById("email").value;
    const idclient = document.getElementById("idclient").value;
    const idcommande = document.getElementById("idcommande").value;

    const response = await fetch("/create-payment-intent", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
            "X-CSRF-TOKEN": "{{ csrf_token() }}"
        },
        body: JSON.stringify({
            amount: amount,
            name: name,
            email: email,
            idclient: idclient,
            idcommande: idcommande,
            latitude: latitude,
            longitude: longitude
        })
    });

    const data = await response.json();

    const result = await stripe.confirmCardPayment(data.clientSecret, {
        payment_method: {
            card: card,
            billing_details: {
                name: name,
                email: email,
            }
        }
    });

    if (result.error) {
        document.getElementById("card-errors").textContent = result.error.message;
        submitButton.disabled = false;
        buttonText.textContent = "{{ __('messages.pay') }}";
        spinner.classList.add("d-none");
    } else {
        if (result.paymentIntent.status === "succeeded") {
            await fetch("/store-transaction", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": "{{ csrf_token() }}"
                },
                body: JSON.stringify({
                    payment_intent: result.paymentIntent.id,
                    amount: amount,
                    name: name,
                    email: email,
                    idclient: idclient,
                    idcommande: idcommande,
                    latitude: latitude,
                    longitude: longitude
                })
            });

            window.location.href = "/merci/" + idcommande;
        }
    }
});
</script>




@endpush

@endsection

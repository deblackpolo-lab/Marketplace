@extends('layout')

@section('title', $produit->designation)

@section('og_title', $produit->designation)
@section('og_description', Str::limit($produit->description,150))

@section('og_image', filled($produit->image_produit) ? asset('storage/'.ltrim($produit->image_produit, '/')) : asset('assets/images/storefront-placeholder.svg'))
@section('og_url', url()->current())

@section('content')

<style>

.product-description p{
    line-height:1.9;
    text-align:justify;
    margin-bottom:18px;
}

.product-list{
    padding-left:25px;
    margin-bottom:20px;
}

.product-list li{
    margin-bottom:10px;
    line-height:1.8;
}

.caracteristique {
    display:flex;
    border-bottom:1px solid #ddd;
    padding:10px 0;
}

.carac-title {
    width:40%;
    font-weight:bold;
    color:#333;
}

.carac-value {
    width:60%;
    color:#666;
}


@media(max-width:768px){

    .caracteristique{
        display:block;
    }

    .carac-title,
    .carac-value{
        width:100%;
    }

}


</style>


<div class="container mt-5">

    <div class="card shadow-lg border-0 rounded-4 p-4">

        <div class="row">

            <!-- Image produit -->
            <div class="col-md-5 text-center">

                <img data-storefront-image src="{{ filled($produit->image_produit) ? asset('storage/'.ltrim($produit->image_produit, '/')) : asset('assets/images/storefront-placeholder.svg') }}"
                     class="img-fluid rounded-4 shadow"
                     style="max-height:400px; object-fit:cover;">

                <!-- Boutons contact -->
                <div class="mt-4 d-flex justify-content-center gap-3">

                    <!-- Appel -->
                    <a href="tel:+22892613943"
                       class="btn btn-danger btn-lg rounded-pill px-4">
                        📞 Appeler
                    </a>


                    <!-- WhatsApp -->
                    <a href="https://wa.me/22892613943?text=Bonjour,%20je%20suis%20intéressé%20par%20votre%20produit%20{{ urlencode($produit->designation) }}"
                       target="_blank"
                       class="btn btn-success btn-lg rounded-pill px-4"
                       style="background:#25D366;border:none;">
                        <i class="fab fa-whatsapp"></i> WhatsApp
                    </a>

                </div>

            </div>


            <!-- Informations produit -->
            <div class="col-md-7">

                <h1 class="fw-bold mb-3">
                    {{ $produit->designation }}
                </h1>


                <h2 class="text-danger fw-bold mb-4">
                    {{ number_format($produit->prix,0,' ',' ') }} FCFA
                </h2>


                <div class="border rounded-3 p-3 bg-light">

                    <h5 class="fw-bold">
                        Description
                    </h5>

                   <div class="product-description">
                       {!! formatProductDescription($produit->description) !!}
                    </div>


                            <div class="cart-buttons mb-20">

							<form action="{{route('addcartPost')}}" method="post">

							 {{csrf_field()}}

                                <div class="pro-qty mr-20 mb-xs-20">
                                    <input type="text" name="prod_id" value="{{$produit->id}}" hidden>
									<input type="text" name="qte" value="1">
                                </div>
                                <div class="add-to-cart-btn">

                                @if( session('client') ==  null )

									<a href="{{route('login_client', ['id'=>$produit->id])}}" type="button" style="border-color: transparent; border-radius: 50px; background-color: #c96400; color: white; font-weight: 500;font-size: 15px; padding: 7px 20px;" type="submit"><i class="fa fa-shopping-cart">
									</i> {{ __('messages.apan') }}
									</a>

								@else

									<button style="border-color: transparent; border-radius: 50px; background-color: #c96400; color: white; font-weight: 500;font-size: 15px; padding: 7px 20px;" type="submit"><i class="fa fa-shopping-cart">
									</i> {{ __('messages.apan') }}
									</button>

								@endif

                                </div>

							</form>

                            </div>


                </div>


                <div class="mt-4">

                    <span class="badge bg-success fs-6">
                        Disponible
                    </span>

                </div>


            </div>

        </div>

    </div>

</div>


@endsection

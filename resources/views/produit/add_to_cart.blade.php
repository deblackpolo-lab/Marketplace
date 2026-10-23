@extends('layout')
@section('title','Produit ')
@section('description','Ajouter au panier')

@section('og_title', $product->designation)
@section('og_description', Str::limit($product->description,150))
@section('og_image', asset('storage/'.$product->image_produit))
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


   <div class="breadcrumb-area mb-50">
        <div class="container">
            <div class="row">
                <div class="col">
                    <div class="breadcrumb-container">
                        <ul>

						        @php

									  $lang = app()->getLocale();

								      $catlib =  DB::table('categorie')->where('id', $product->categorie_id)->value("libelle_$lang");

								@endphp
                           <li><a href="{{route('accueil')}}"><i class="fa fa-home"></i> {{ __('messages.acc') }}</a></li>
                            <li><a href="#">{{ $catlib }}</a></li>

                            <li class="active">{{ $product->designation }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>



    <div class="single-product-content ">
        <div class="container" style="max-width: 920px !important; ">

		 @if (session('status'))
                        <div class="alert alert-success" style="font-size: 15px; background-color: #328039; color: white">
                            <i class="ti-check"></i> {{ session('status') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger" style="font-size: 15px; background-color: #fb5757; color: white">
                            <i class="ti-na"></i> {{ session('error') }}
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger" style="font-size: 15px; background-color: #fb5757; color: white" >
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li> <i class="ti-na"></i> {{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif


            <!--=======  single product content container  =======-->
            <div class="single-product-content-container mb-35">
                <div class="row">


                    <div class="col-lg-6 col-md-12 col-xs-12">


                        <!-- product image gallery -->
                        <div
                            class="product-image-slider d-flex flex-custom-xs-wrap flex-sm-nowrap align-items-center mb-sm-35">
                            <!--Modal Tab Menu Start-->
                            <div class="product-small-image-list">
                                <div class="" role="tablist">

								@if( $simimg )

								@foreach ( $simimg as $simimgs )

                                    <div class="single-small-image img-full">
                                        <a data-toggle="tab" id="single-slide-tab-1" href="#single-slide1"><img
                                                src="{{asset('storage/'.$simimgs->img)}}" class="img-fluid"
                                                alt=""></a>
                                    </div>

								@endforeach

								@else

								 <div class="single-small-image img-full">

                                    </div>

								@endif

                                </div>
                            </div>
                            <!--Modal Tab Menu End-->

                            <!--Modal Tab Content Start-->
                            <div class="tab-content product-large-image-list">
                                <div class="tab-pane fade show active" id="single-slide1" role="tabpanel"
                                    aria-labelledby="single-slide-tab-1">
                                    <!--Single Product Image Start-->
                                    <div class="single-product-img easyzoom img-full">
                                        <img src="{{asset('storage/'.$product->image_produit)}}"  class="img-fluid"
                                            alt="">
                                        <a href="{{asset('storage/'.$product->image_produit)}}"
                                            class="big-image-popup"><i class="fa fa-search-plus"></i></a>
                                    </div>

                                   @php
                                        $telephone = "22892613943";
                                        $productUrl = url()->current();

                                        $whatsappMessage = "Bonjour, je suis intéressé par votre produit :\n\n";
                                        $whatsappMessage .= "🛍️ Produit : {$product->designation}\n";
                                        $whatsappMessage .= "💰 Prix : {$product->prix} FCFA\n";
                                        $whatsappMessage .= "🔗 Voir le produit : {$productUrl}";


                                         $secimg = DB::table('similaire')
                                            ->where('produit_id', $product->id)
                                            ->get();


                                    @endphp

                                    <div class="mt-3 d-flex gap-2">

                                        <a href="tel:+{{ $telephone }}"
                                           class="btn btn-danger w-50">
                                            <i class="fa fa-phone"></i> Appeler
                                        </a>

                                         &nbsp;&nbsp;&nbsp;

                                        <a href="https://wa.me/{{ $telephone }}?text={{ urlencode($whatsappMessage) }}"
                                           target="_blank"
                                           class="btn btn-success w-50">
                                            <i class="fa-brands fa-whatsapp"></i> WhatsApp
                                        </a>

                                    </div>

                                    <!--Single Product Image End-->
                                </div>

                            </div>
                            <!--Modal Content End-->

                        </div>
                        <!-- end of product image gallery -->
                    </div>
                    <div class="col-lg-6 col-md-12 col-xs-12">
                        <!-- product quick view description -->
                        <div class="product-feature-details">
                            <h2 class="product-title mb-15">{{$product->designation}}</h2>

                            <p class="product-rating">
                                <i class="fa fa-star active"></i>
                                <i class="fa fa-star active"></i>
                                <i class="fa fa-star active"></i>
                                <i class="fa fa-star active"></i>
                                <i class="fa fa-star"></i>


                            </p>

                            <h2 class="product-price mb-15">


								<span class="discounted-price">{{$product->prix}} FCFA</span>


                            </h2>

                            <p class="product-description mb-20">  {!! formatProductDescription($product->description) !!}  </p>

							@if( session('client') !=  null )
                            <div class="cart-buttons mb-20">

							<form action="{{route('addcartPost')}}" method="post">

							 {{csrf_field()}}

                                <div class="pro-qty mr-20 mb-xs-20">
                                    <input type="text" name="prod_id" value="{{$product->id}}" hidden>
									<input type="text" name="qte" value="1">
                                </div>
                                <div class="add-to-cart-btn">

									<button style="border-color: transparent; border-radius: 50px; background-color: #c96400; color: white; font-weight: 500;font-size: 15px; padding: 7px 20px;" type="submit"><i class="fa fa-shopping-cart">
									</i> {{ __('messages.apan') }}
									</button>

                                </div>

							</form>

                            </div>
							@endif


                            <div class="single-product-category mb-20">
                                <h3>{{ __('messages.catt') }} : <span><a href="shop-left-sidebar.html">{{ $catlib }}</a>
                            </div>



                            @if($secimg->count())

                                <div class="mt-4">
                                    <h5>Autres images</h5>

                                    <div class="row">
                                        @foreach($secimg as $img)
                                            <div class="col-3 mb-3">
                                                <a href="{{ asset('storage/'.$img->img) }}" class="big-image-popup">
                                                    <img src="{{ asset('storage/'.$img->img) }}"
                                                         class="img-fluid rounded border"
                                                         style="width:100%;height:100px;object-fit:cover;">
                                                </a>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                @endif


                           @php
                                $productUrl = url()->current();
                                $message = "️ {$product->designation}\n Prix : {$product->prix} FCFA\n Voir ici : {$productUrl}";
                            @endphp



                            <div class="social-share-buttons">
                                <h3>{{ __('messages.parp') }}</h3>
                                <ul>
                                    <!-- WhatsApp -->
                                    <li>
                                        <a class="whatsapp"
                                           href="https://wa.me/?text={{ urlencode($message) }}"
                                           target="_blank">
                                            <i class="fa-brands fa-whatsapp"></i>
                                        </a>
                                    </li>

                                    <!-- Facebook -->
                                    <li>
                                        <a class="facebook"
                                           href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($productUrl) }}"
                                           target="_blank">
                                            <i class="fa-brands fa-facebook"></i>
                                        </a>
                                    </li>

                                    <!-- TikTok (copie lien) -->
                                    <li>
                                        <a class="tiktok" href="#" id="share-tiktok">
                                            <i class="fa-brands fa-tiktok"></i>
                                        </a>
                                    </li>
                                </ul>

                                <small id="tiktok-msg" style="display:none;color:green;">
                                    ✅ Lien copié ! Collez-le dans TikTok
                                </small>
                            </div>



                        </div>
                        <!-- end of product quick view description -->
                    </div>
                </div>
            </div>

            <!--=======  End of single product content container  =======-->

        </div>

    </div>


	    <div class="slider related-product-slider mb-35">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <!--=======  multisale  slider section title  =======-->

                    <div class="section-title">
                        <h3>{{ __('messages.prore') }}</h3>
                    </div>

                    <!--=======  End of multisale slider section title  =======-->
                </div>
            </div>
            <div class="row">
                <div class="col-lg-12">
                    <!--=======  related product slider wrapper  =======-->

                  <div class="banner-slider-container">
                        <!--=======  single related slider product  =======-->

						@foreach($rela as $relas)

                        <div class="gf-product  banner-slider-product">

                            <div class="image">

							 @php

									  $lang = app()->getLocale();

								      $catlibr =  DB::table('categorie')->where('id', $relas->categorie_id)->value("libelle_$lang");

								@endphp

                                <a href="{{route('add_to_cart',['id'=>$relas->id])}}">

								      <span class="onsale">{{$relas->prix}} FCFA</span>

                                    <img src="{{asset('storage/'.$relas->image_produit)}}" style="height: 150px !important;"  class="img-fluid" alt="">
                                </a>



                                <div class="product-hover-icons">

                                    <a href="{{route('add_to_cart',['id'=>$relas->id])}}" data-tooltip="Ajouter au panier"> <span class="icon_cart_alt"></span></a>



                               <!--<a type="button" href="#" data-id="{{$relas->id}}" data-toggle="tooltip" data-tooltip="Détail produit" class="btn btn-outline-danger data-detail"><i class="fa fa-search"></i> </a>-->
							   </div>
                            </div>
                            <div class="product-content mb-20">
                                <div class="product-categories">
								<a href="shop-left-sidebar.html">{{$relas->designation}}</a></br>
                                    <a href="shop-left-sidebar.html">{{ $catlibr }}</a>,

                                </div>

                            </div>

                        </div>

                      @endforeach

                        <!--=======  End of single related slider product  =======-->

                    </div>

                    <!--=======  End of related product slider wrapper  =======-->
                </div>
            </div>
        </div>
    </div>





   @push('scripts')

   <style>

        .social-share-buttons ul li a i.fa-facebook {
         color: #ffffff !important;
        }

        .social-share-buttons ul li a i.fa-whatsapp {
         color: #ffffff !important;
        }

        .social-share-buttons ul li a i.fa-tiktok {
         color: #ffffff !important;
        }


        .whatsapp { background: #25D366; }
        .facebook { background: #435aa7; }
        .tiktok { background: #000; }

   </style>


            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const btn = document.getElementById('share-tiktok');
                    const msg = document.getElementById('tiktok-msg');
                    const link = "{{ $productUrl }}";

                    if(btn){
                        btn.addEventListener('click', function (e) {
                            e.preventDefault();

                            navigator.clipboard.writeText(link).then(() => {
                                msg.style.display = 'inline';
                                setTimeout(() => {
                                    msg.style.display = 'none';
                                }, 2000);
                            });
                        });
                    }
                });
         </script>





    @endpush


@endsection
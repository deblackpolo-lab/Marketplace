@extends('layout')
@section('title','Notre catalogue de produit ')
@section('description','Notre catalogue de produit')
@section('content')
	<!--=============================================
	=            Shop page container         =
	=============================================-->
	<div class="shop-page-container mb-50">
		<div class="container">
			<div class="row">
				<div class="col-lg-3 order-2 order-lg-1">
					<!--=======  sidebar area  =======-->

					<div class="sidebar-area">
					<div class="sidebar mb-45" style="margin-top:35px;">
							<h3 class="sidebar-title" style="text-align:center">{{ __('messages.fcat') }}</h3>
							<form action="{{route('articles-par-categorie')}}" method="post"  enctype="multipart/form-data">
							{{csrf_field()}}
							<div class="login-form">
								<div class="row">
									<div class="col-md-12 col-12 mb-10">
                                   <select class="nice-select" style="width:102%;text-align:center" name="categ">
									<option value="">{{ __('messages.scat') }}</option>
									@foreach($cat as $cats)
                                    <option value="{{$cats->id}}"> {{$cats->libelle}} </option>
						            @endforeach
                                   </select>
									</div>
									<div class="col-md-12">
									<button type="submit" class="register-button mt-0" style="width:100%;text-align:center">{{ __('messages.rec') }}</button>
								</div>
								</div>
								</div>

					</div>

						<div class="sidebar mb-35">
							<h3 class="sidebar-title">{{ __('messages.catpr') }}</h3>
							<ul class="product-categories">
						<!--=======  single sidebar  =======-->

						@foreach($cat as $cats)

							<li><a class="active" href="{{route('articles-par-categorie2',['id'=>$cats->id])}}">{{$cats->libelle}}</a></li>
							@endforeach
							</ul>
						</div>

						<!--=======  End of single sidebar  =======-->



						<!--=======  End of single sidebar  =======-->

						<!--=======  single sidebar  =======-->



						<!--=======  End of single sidebar  =======-->
					</div>

					<!--=======  End of sidebar area  =======-->
				</div>
				<div class="col-lg-9 order-1 order-lg-2 mb-sm-35 mb-xs-35">

					<!--=======  shop page banner  =======-->



					<!--=======  End of shop page banner  =======-->

					<!--=======  Shop header  =======-->

					<div class="shop-header mb-35">
						<div class="row">
						</div>
					</div>



					<!--=======  End of Shop header  =======-->

					<!--=======  Grid list view  =======-->
					@if ($prodc > 0)

					<div class="shop-product-wrap grid row no-gutters mb-35">

						@foreach($rechprod as $rechprods)
						<div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12">
							<!--=======  Grid view product  =======-->

							<div class="gf-product shop-grid-view-product">

							   @if($rechprods->dispo == "Oui")

								<div class="image">
									<a href="{{route('add_to_cart',['id'=>$rechprods->id])}}">
										<img src="{{asset('storage/'.$rechprods->image_produit)}}" class="img-fluid" style="width:300px;height:225px;">
									</a>

								</div>

								@else

                                 <div class="image">
									<a @if($rechprods->dispo == "Oui")  href="{{route('add_to_cart',['id'=>$rechprods->id])}}" @endif >
										<img src="{{asset('storage/'.$rechprods->image_produit)}}" class="img-fluid" style="width:300px;height:225px;">
									</a>

								</div>

                                     <div class="product-hover-icons">

                                               <label style="padding:7px; border-radius:15px; color:white" class="badge badge-warning">{{ __('messages.ndispo') }}</label>

                                     </div>

								@endif

								<div class="product-content">
									@php

									  $lang = app()->getLocale();

								      $catlib =  DB::table('categorie')->where('id', $rechprods->categorie_id)->value("libelle_$lang");

								      $pr =  number_format($rechprods->prix, 0, ' ', ' ');

								@endphp
									<div class="product-categories">

										<a href="">{{$catlib}}</a>
									</div>
									<h3 class="product-title"><a href="#" data-id="{{$rechprods->id}}" class="data-detail">{{ \Illuminate\Support\Str::limit($rechprods->designation, 20, '...') }}</a></h3>
									<div class="price-box">



									<span class="discounted-price">{{$pr}} FCFA</span>



									</div>
								</div>

							</div>

							<!--=======  End of Shop list view product  =======-->
						</div>
						@endforeach
					</div>

					<div class="pagination-container">
						<div class="container">
							<div class="row">
								<div class="col-lg-12">
									<!--=======  pagination-content  =======-->

									<div class="pagination-content text-center" style="text-align:center">
										<ul style="text-align:center">
											{{ $rechprod->links() }}

										</ul>
									</div>

									<!--=======  End of pagination-content  =======-->
								</div>
							</div>
						</div>
					</div>


					@endif


                @if ($fouc > 0)

                   <div class="shop-product-wrap grid row no-gutters mb-35">

						@foreach($fou as $fous)
						<div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12">
							<!--=======  Grid view product  =======-->

							<div class="gf-product shop-grid-view-product">
								<div class="image">
									<a href="{{route('articles-par-boutique',['id'=>$fous->id])}}">
										<img src="{{asset('storage/'.$fous->photo)}}" class="img-fluid" style="width:300px;height:225px;">
									</a>

								</div>
								<div class="product-content">

									<div class="product-categories">

										<a href=""></a>
									</div>
									<h3 class="product-title"><a href="{{route('articles-par-boutique',['id'=>$fous->id])}}">{{$fous->nom}}</a></h3>
									<div class="price-box">

									</div>
								</div>

							</div>

							<!--=======  End of Shop list view product  =======-->
						</div>
						@endforeach
					</div>

                        <div class="pagination-container">
						<div class="container">
							<div class="row">
								<div class="col-lg-12">
									<!--=======  pagination-content  =======-->

									<div class="pagination-content text-center" style="text-align:center">
										<ul style="text-align:center">
											{{ $fou->links() }}

										</ul>
									</div>

									<!--=======  End of pagination-content  =======-->
								</div>
							</div>
						</div>
					</div>


					@endif


                @if ($catc > 0)

                  <div class="shop-product-wrap grid row no-gutters mb-35">

						@foreach($categorie as $categories)
						<div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12">
							<!--=======  Grid view product  =======-->

							<div class="gf-product shop-grid-view-product">
								<div class="image">
									<a href="{{route('articles-par-categorie2',['id'=>$categories->id])}}">
										<img src="{{asset('storage/'.$categories->image_categorie)}}" class="img-fluid" style="width:300px;height:225px;">
									</a>

								</div>
								<div class="product-content">

									<div class="product-categories">

										<a href=""></a>
									</div>
									<h3 class="product-title"><a href="{{route('articles-par-categorie2',['id'=>$categories->id])}}">{{$categories->libelle}}</a></h3>
									<div class="price-box">

									</div>
								</div>

							</div>

							<!--=======  End of Shop list view product  =======-->
						</div>
						@endforeach
					</div>


                    <div class="pagination-container">
						<div class="container">
							<div class="row">
								<div class="col-lg-12">
									<!--=======  pagination-content  =======-->

									<div class="pagination-content text-center" style="text-align:center">
										<ul style="text-align:center">
											{{ $categorie->links() }}

										</ul>
									</div>

									<!--=======  End of pagination-content  =======-->
								</div>
							</div>
						</div>
					</div>


					@endif



				@if ( ($prodc == 0) && ($fouc == 0) && ($catc == 0) )
						<div class="shop-product-wrap grid row no-gutters mb-35">
						{{ __('messages.resua') }}
						</div>
					@endif
					<!--=======  End of Grid list view  =======-->

					<!--=======  Pagination container  =======-->


					<!--=======  End of Pagination container  =======-->

				</div>
			</div>
		</div>
	</div>

@push('scripts')

	<style>
    .single-category {
        border-left: solid 1px #a2b3c2 !important;
        overflow: hidden; /* Pour éviter que l'image déborde */
    }

	.single-best-seller-item {
        border-left: solid 1px #a2b3c2 !important;
        overflow: hidden; /* Pour éviter que l'image déborde */
    }

    .single-category .category-image img {
        transition: transform 0.3s ease;
    }

   .single-category:hover .category-image img {
    transform: scale(1.1);
   }

   #monElement {
    width: 200px !important;
   }


        .product-feature-details .social-share-buttons ul li a i.fa-facebook {
         color: #ffffff !important;
        }

        .product-feature-details .social-share-buttons ul li a i.fa-whatsapp {
         color: #ffffff !important;
        }

        .product-feature-details .social-share-buttons ul li a i.fa-tiktok {
         color: #ffffff !important;
        }


        .whatsapp { background: #25D366; }
        .facebook { background: #435aa7; }
        .tiktok { background: #000; }


</style>


<script>
$(".data-detail").on('click', function (e) {

    e.preventDefault();

    var id = $(this).data('id');

    $.get('/Produits/' + id, function (data) {

        // URL du produit avec préfixe de langue géré par LaravelLocalization
        let productUrl = window.location.origin + '/produits/' + data.produ.id;

        // Message WhatsApp
        let whatsappMessage =
            "️ " + data.produ.designation + "\n" +
            " Prix : " + data.produ.prix + " FCFA\n" +
            " Voir ici : " + productUrl;

        // Liens de partage
        let whatsappLink = "https://wa.me/?text=" + encodeURIComponent(whatsappMessage);
        let facebookLink = "https://www.facebook.com/sharer/sharer.php?u=" + encodeURIComponent(productUrl);

        // HTML du modal
        let html = `
        <div class="row">
            <div class="col-lg-5 col-md-6 col-xs-12">
                <img src="/storage/${data.produ.image_produit}" class="img-fluid" style="border-radius:10px; object-fit:cover">
            </div>
            <div class="col-lg-7 col-md-6 col-xs-12">
                <div class="product-feature-details">
                    <h2 class="product-title mb-15">${data.produ.designation}</h2>
                    <h2 class="product-price mb-15"><span class="discounted-price">${data.produ.prix} FCFA</span></h2>
                    <p class="product-description mb-20">${data.produ.description}</p>

                    <div class="social-share-buttons">
                        <h3>{{ __('messages.parp') }}</h3>
                        <ul>
                            <li><a href="${whatsappLink}" target="_blank" class="whatsapp" ><i class="fa-brands fa-whatsapp"></i></a></li>
                            <li><a href="${facebookLink}" target="_blank" class="facebook" ><i class="fa-brands fa-facebook"></i></a></li>
                            <li><a href="#" class="tiktok" data-link="${productUrl}"><i class="fa-brands fa-tiktok"></i></a></li>

                        </ul>
                        <small id="copy-msg" style="display:none;color:green;">Lien copié ✔</small>
                    </div>
                </div>
            </div>
        </div>`;

        $('#voir').html(html);
        $('#Detailmodal').modal('show');
    });
});

// TikTok = copie du lien
$(document).on('click', '.tiktok', function(e) {
    e.preventDefault();
    let link = $(this).data('link');
    navigator.clipboard.writeText(link).then(function() {
        $('#copy-msg').fadeIn().delay(1500).fadeOut();
    });
});
</script>


    <script>
	      document.getElementById('monElement').style.width = '200px';
    </script>

@endpush


@endsection

	<!--=====  End of Shop page container  ======-->
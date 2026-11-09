@extends('layout')

@section('title','Accueil ')
@section('description','Accueil')
@section('content')



<div class="hero-slider-with-category-container mt-15 mb-15">
		<div class="container">
			<div class="row">
				<div class="col-lg-3 col-md-12">
					<!--=======  slider left category  =======-->

					<div class="hero-side-category">
						<!-- Category Toggle Wrap -->
						<div class="category-toggle-wrap">
							<!-- Category Toggle -->
							<button class="category-toggle"> <span class="arrow_carrot-right_alt2 mr-2"></span>
							{{ __('messages.tocat') }}</button>
						</div>

						<!-- Category Menu -->
						<nav class="category-menu">
							<ul>
							@foreach($cat as $cats)
							@php

							   $libcat = strtoupper($cats->libelle);

							@endphp
								<li class=""><a href="{{route('articles-par-categorie2',['id'=>$cats->id])}}">  {{ __('messages.cate', ['catego' => $libcat ]) }}</a>

								</li>
							@endforeach
								<!-- <li><a href="#" id="more-btn"><span class="icon_plus_alt2"></span> Toutes les catégories</a></li> -->
							</ul>
						</nav>
					</div>

					<!--=======  End of slider left category  =======-->
				</div>

				<div class="col-lg-9 col-md-12">
					<!--=======  slider container  =======-->

					<div class="slider-container">
						<!--=======  Slider area  =======-->

						<div class="hero-slider-three">
							<!--=======  hero slider item  =======-->

							<div class="hero-slider-item slider-bg-2">
								<div class="slider-content">

									<p><img src="{{ asset('assets/images/icon-slider.png') }}" alt=""><span ><font color="#fff"  style="font-weight:550; size:20px">{{ __('messages.vp') }} </font></span></p>

									<p><img src="{{ asset('assets/images/icon-slider.png') }}" alt=""> <span><font color="#fff">{{ __('messages.comm') }}</font></span></p>

								 @if( session('client') ==  null )

									<a href="{{route('register')}}" style="background-color: white; color: black" class="slider-two-btn mt-20">{{ __('messages.reg') }}</a>

								@endif

								</div>
							</div>

							<div class="hero-slider-item slider-bg-1">
								<div class="slider-content">

									<p><img src="{{ asset('assets/images/icon-slider.png') }}" alt=""><span ><font color="#fff"  style="font-weight:550; size:20px">{{ __('messages.vp') }} </font></span></p>

									<p><img src="{{ asset('assets/images/icon-slider.png') }}" alt=""> <span><font color="#fff">{{ __('messages.comm') }}</font></span></p>

								 @if( session('client') ==  null )

									<a href="{{route('register')}}" style="background-color: white; color: black" class="slider-two-btn mt-20">{{ __('messages.reg') }}</a>

								@endif

								</div>
							</div>



							<!--=======  End of hero slider item  =======-->


							<!--=======  Hero slider item  =======-->



							<!--=======  End of Hero slider item  =======-->

						</div>

						<!--=======  End of Slider area  =======-->
					</div>

					<!--=======  End of slider container  =======-->
				</div>


			</div>
		</div>
	</div>

	<!--=====  End of Hero slider with category   ======-->



	<!--=============================================
	=            Policy area         =
	=============================================-->

	<div class="policy-section mb-35 mt-35">
		<div class="container">
			<div class="row">
				<div class="col-lg-12">
					<div class="policy-titles d-flex align-items-center flex-wrap">
						<!--=============================================
						=            single policy         =
						=============================================-->

						<div class="single-policy">
							<span><i class="fa fa-shopping-cart" style="color:  #435aa7; font-size: 30px"></i></span>
							<p> {{ __('messages.effcom') }}</p>
						</div>

						<!--=====  End of single policy  ======-->
						<!--=======  single policy  =======-->

						<div class="single-policy">
							<span><i class="fa fa-map" style="color:  #435aa7; font-size: 30px"></i></span>
							<p> {{ __('messages.bene') }}</p>
						</div>

						<!--=======  End of single policy  =======-->


						<!--=======  single policy  =======-->

						<div class="single-policy">
							<span><i class="fa fa-refresh" style="color:  #435aa7; font-size: 30px"></i></span>
							<p> {{ __('messages.qual') }}</p>
						</div>

						<!--=======  End of single policy  =======-->



					</div>
				</div>
			</div>
		</div>
	</div>

	<!--=====  End of Policy area  ======-->

	<!--=============================================
	=            category slider         =
	=============================================-->




		<div class="slider category-slider mb-35">
		<div class="container">
			<div class="row">
				<div class="col-lg-12">
					<!--=======  category slider section title  =======-->

					<div class="section-title">
						<h3>{{ __('messages.bouti') }}</h3>
					</div>

					<!--=======  End of category slider section title  =======-->

				</div>
			</div>
			<div class="row">
				<div class="col-lg-12">
					<!--=======  category container  =======-->

					<div class="category-slider-container">

						<!--=======  single category  =======-->

						@foreach($fou as $fous)



					<div class="single-category">
						<div class="category-image">
							<a href="{{route('articles-par-boutique',['id'=>$fous->id])}}" title="{{$fous->nom}}">
								<img data-storefront-image src="{{ filled($fous->photo) ? asset('storage/'.ltrim($fous->photo, '/')) : asset('assets/images/storefront-placeholder.svg') }}" style="height: 100px; width:150px" class="img-fluid" alt="">
							</a>
						</div>
						<div class="category-title mb-20">
							<h3>
								<a href="{{route('articles-par-boutique',['id'=>$fous->id])}}"> {{$fous->nom}}</a>

							</h3>
						</div>
						</br>
					</div>


					   @endforeach

						<!--=======  End of single category  =======-->

					</div>

					<!--=======  End of category container  =======-->

				</div>
			</div>
		</div>
	</div>



	<div class="slider category-slider mb-35">
		<div class="container">
			<div class="row">
				<div class="col-lg-12">
					<!--=======  category slider section title  =======-->

					<div class="section-title">
						<h3>{{ __('messages.allcat') }}</h3>
					</div>

					<!--=======  End of category slider section title  =======-->

				</div>
			</div>
			<div class="row">
				<div class="col-lg-12">
					<!--=======  category container  =======-->

					<div class="category-slider-container">

						<!--=======  single category  =======-->

						@foreach($categorie as $categories)

					<div class="single-category">
						<div class="category-image">
							<a href="{{route('articles-par-categorie2',['id'=>$categories->id])}}" title="{{$categories->libelle}}">
								<img data-storefront-image src="{{ filled($categories->image_categorie) ? asset('storage/'.ltrim($categories->image_categorie, '/')) : asset('assets/images/storefront-placeholder.svg') }}" style="height: 100px; width:150px" class="img-fluid" alt="">
							</a>
						</div>
						<div class="category-title mb-20">
							<h3>
								<a href="{{route('articles-par-categorie2',['id'=>$categories->id])}}"> {{$categories->libelle}}</a>

							</h3>
						</div>
						</br>
					</div>


					   @endforeach

						<!--=======  End of single category  =======-->

					</div>

					<!--=======  End of category container  =======-->

				</div>
			</div>
		</div>
	</div>

	<!--=====  End of category slider  ======-->

	<!--=============================================
	=            Tab slider         =
	=============================================-->



	<!--=====  End of Tab slider  ======-->



		<div class="slider slider-with-banner mb-0">
		<div class="container">
			<div class="row">
				<div class="col-lg-12">
					<!--=======  blog slider section title  =======-->

					<div class="section-title coffee-title">
						<h3>{{ __('messages.pdv') }}</h3>
					</div>

					<!--=======  End of blog slider section title  =======-->
				</div>
			</div>

			<div class="row">

				<div class="col-lg-12">
					<!--=======  banner slider wrapper  =======-->

					<div class="banner-slider-wrapper">
						<div class="row no-gutters">

							<div class="col-lg-12 col-md-12 col-sm-12">
								<!--=======  banner slider container  =======-->

								<div class="banner-slider-container">

									<!--=======  single banner slider product  =======-->

								@foreach($produit as $produits)

									<div class="gf-product banner-slider-product">

										<div class="image">
												<a href="#" data-id="{{$produits->id}}" class="data-detail">

												 @php

                                                           $ppp =  number_format($produits->prix, 0, ' ', ' ');


                                                        $ent = \Carbon\Carbon::parse($produits->dateent);

                                                        $fin = $ent->copy()->addMonth()->format('Y-m-d');

                                                        $today = date('Y-m-d');



												@endphp



                                           <div style="
                                                position:absolute;
                                                left:20px;
                                                top:20px;
                                                z-index:42;
                                                display:flex;
                                                flex-direction:column;
                                                gap:8px;
                                                align-items:flex-start;
                                            ">

                                                <span class="onsale" style="
                                                    position:relative;
                                                    left:auto;
                                                    top:auto;
                                                ">
                                                    {{$ppp}} FCFA
                                                </span>

                                                @if($today < $fin)

                                                    <span style="
                                                        background:#ff9800;
                                                        color:white;
                                                        padding:6px 12px;
                                                        border-radius:20px;
                                                        font-weight:bold;
                                                        display:inline-block;
                                                    ">
                                                        {{ __('messages.'.$produits->statent) }}
                                                    </span>

                                                @endif

                                            </div>

													<img data-storefront-image src="{{ filled($produits->image_produit) ? asset('storage/'.ltrim($produits->image_produit, '/')) : asset('assets/images/storefront-placeholder.svg') }}" style="height: 150px !important; border-radius: 10px !important" class="img-fluid" alt="" >
												</a>
												<div class="product-hover-icons">

												  @if( session('client') ==  null )
													  <a class="active" href="{{route('login_client', ['id'=>$produits->id])}}" data-tooltip="{{ __('messages.apan') }}"> <span class="icon_cart_alt"></span></a>
												  @else
													<a class="active" href="{{route('add_to_cart',['id'=>$produits->id])}}" data-tooltip="{{ __('messages.apan') }}"> <span class="icon_cart_alt"></span></a>
												  @endif



													<a type="button" href="#" data-id="{{$produits->id}}" data-toggle="tooltip" data-tooltip="{{ __('messages.dpr') }}" class="btn btn-outline-danger data-detail"><i class="fa fa-search"></i> </a>

												</div>
											</div>

										<div class="product-content mb-20">
												<div class="product-categories">

														<a href="#" data-id="{{$produits->id}}" class="data-detail">{{ \Illuminate\Support\Str::limit($produits->designation, 15, '...') }}</a>

												</div>

											</div>

									</div>
									@endforeach

									</div>



								<!--=======  End of banner slider container  =======-->


							</div>
						</div>
					</div>

					<!--=======  End of banner slider wrapper =======-->
				</div>
			</div>
		</div>
	</div>


		<div class="slider slider-with-banner">
		<div class="container">

			<div class="row">

				<div class="col-lg-12">
					<!--=======  banner slider wrapper  =======-->

					<div class="banner-slider-wrapper">
						<div class="row no-gutters">

							<div class="col-lg-12 col-md-12 col-sm-12">
								<!--=======  banner slider container  =======-->



									<div class="banner-slider-container">


										@foreach($produito as $produitos)


									<div class="gf-product banner-slider-product">

											<div class="image">
												<a href="#" data-id="{{$produitos->id}}" class="data-detail">
												@php

												$pp =  number_format($produitos->prix, 0, ' ', ' ');

												 $entt = \Carbon\Carbon::parse($produitos->dateent);

                                                        $fint = $entt->copy()->addMonth()->format('Y-m-d');

                                                        $today = date('Y-m-d');
												@endphp

													    <div style="
                                                position:absolute;
                                                left:20px;
                                                top:20px;
                                                z-index:42;
                                                display:flex;
                                                flex-direction:column;
                                                gap:8px;
                                                align-items:flex-start;
                                            ">

                                                <span class="onsale" style="
                                                    position:relative;
                                                    left:auto;
                                                    top:auto;
                                                ">
                                                    {{$pp}} FCFA
                                                </span>

                                                @if($today < $fint)

                                                    <span style="
                                                        background:#ff9800;
                                                        color:white;
                                                        padding:6px 12px;
                                                        border-radius:20px;
                                                        font-weight:bold;
                                                        display:inline-block;
                                                    ">
                                                       {{ __('messages.'.$produitos->statent) }}
                                                    </span>

                                                @endif

                                            </div>

													<img data-storefront-image src="{{ filled($produitos->image_produit) ? asset('storage/'.ltrim($produitos->image_produit, '/')) : asset('assets/images/storefront-placeholder.svg') }}" style="height: 150px !important; border-radius: 10px !important " class="img-fluid" alt="">
												</a>
												<div class="product-hover-icons">
													@if( session('client') ==  null )
													  <a class="active" href="{{route('login_client', ['id'=>$produitos->id])}}" data-tooltip="Ajouter au panier"> <span class="icon_cart_alt"></span></a>
												  @else
													<a class="active" href="{{route('add_to_cart',['id'=>$produitos->id])}}" data-tooltip="Ajouter au panier"> <span class="icon_cart_alt"></span></a>
												  @endif
													<a type="button" href="#" data-id="{{$produitos->id}}" data-toggle="tooltip" data-tooltip="Détail produit" class="btn btn-outline-danger data-detail"><i class="fa fa-search"></i> </a>
												</div>
											</div>

										<div class="product-content mb-20">
												<div class="product-categories">
                                                    <a href="#" data-id="{{$produitos->id}}" class="data-detail">{{ \Illuminate\Support\Str::limit($produitos->designation, 15, '...') }}</a>
												</div>

											</div>

									</div>
									@endforeach



									<!--=======  End of single banner slider product =======-->
								</div>

								<!--=======  End of banner slider container  =======-->


							</div>
						</div>
					</div>

					<!--=======  End of banner slider wrapper =======-->
				</div>
			</div>
		</div>
	</div>


		<div class="slider slider-with-banner mb-35">
		<div class="container">

			<div class="row">

				<div class="col-lg-12">
					<!--=======  banner slider wrapper  =======-->

					<div class="banner-slider-wrapper">
						<div class="row no-gutters">

							<div class="col-lg-12 col-md-12 col-sm-12">
								<!--=======  banner slider container  =======-->



									<div class="banner-slider-container">


										@foreach($produitoo as $produitoos)


									<div class="gf-product banner-slider-product">

											<div class="image">
												<a href="#" data-id="{{$produitoos->id}}" class="data-detail">
												@php

												$ppos =  number_format($produitoos->prix, 0, ' ', ' ');

												 $ente = \Carbon\Carbon::parse($produitoos->dateent);

                                                        $fine = $ente->copy()->addMonth()->format('Y-m-d');

                                                        $today = date('Y-m-d');
												@endphp

													    <div style="
                                                position:absolute;
                                                left:20px;
                                                top:20px;
                                                z-index:42;
                                                display:flex;
                                                flex-direction:column;
                                                gap:8px;
                                                align-items:flex-start;
                                            ">

                                                <span class="onsale" style="
                                                    position:relative;
                                                    left:auto;
                                                    top:auto;
                                                ">
                                                    {{$ppos}} FCFA
                                                </span>

                                                @if($today < $fine)

                                                    <span style="
                                                        background:#ff9800;
                                                        color:white;
                                                        padding:6px 12px;
                                                        border-radius:20px;
                                                        font-weight:bold;
                                                        display:inline-block;
                                                    ">
                                                        {{ __('messages.'.$produitoos->statent) }}
                                                    </span>

                                                @endif

                                            </div>

													<img data-storefront-image src="{{ filled($produitoos->image_produit) ? asset('storage/'.ltrim($produitoos->image_produit, '/')) : asset('assets/images/storefront-placeholder.svg') }}" style="height: 150px !important; border-radius: 10px !important " class="img-fluid" alt="">
												</a>
												<div class="product-hover-icons">
													@if( session('client') ==  null )
													  <a class="active" href="{{route('login_client', ['id'=>$produitoos->id])}}" data-tooltip="Ajouter au panier"> <span class="icon_cart_alt"></span></a>
												  @else
													<a class="active" href="{{route('add_to_cart',['id'=>$produitoos->id])}}" data-tooltip="Ajouter au panier"> <span class="icon_cart_alt"></span></a>
												  @endif
													<a type="button" href="#" data-id="{{$produitoos->id}}" data-toggle="tooltip" data-tooltip="Détail produit" class="btn btn-outline-danger data-detail"><i class="fa fa-search"></i> </a>
												</div>
											</div>

										<div class="product-content mb-20">
												<div class="product-categories">

											        <a href="#" data-id="{{$produitoos->id}}" class="data-detail">{{ \Illuminate\Support\Str::limit($produitoos->designation, 15, '...') }}</a>

												</div>

											</div>

									</div>
									@endforeach



									<!--=======  End of single banner slider product =======-->
								</div>

								<!--=======  End of banner slider container  =======-->


							</div>
						</div>
					</div>

					<!--=======  End of banner slider wrapper =======-->
				</div>
			</div>
		</div>
	</div>


 @if(isset($best) && $best->count() > 0)

<div class="slider slider-with-banner mb-35">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">

                <div class="section-title">
                    <h3>{{ __('messages.lpcom') }}</h3>
                </div>

                <div class="banner-slider-wrapper">
                    <div class="row no-gutters">
                        <div class="col-lg-12 col-md-12 col-sm-12">

                            <div class="banner-slider-container">

                                @foreach($best as $bests)

                                    @php
                                        $lang = app()->getLocale();

                                        $imgseller = null;
                                        $desi = null;
                                        $pr = null;

                                        if (!empty($bests->produit_id)) {

                                            $produit = DB::table('produit')
                                                ->select(
                                                    'image_produit',
                                                    "designation_$lang as designation",
                                                    'id',
                                                    'categorie_id',
                                                    'dispo',
                                                    'prix'
                                                )
                                                ->where('dispo', 'Oui')
                                                ->where('id', $bests->produit_id)
                                                ->first();

                                            if ($produit) {
                                                $imgseller = $produit->image_produit;
                                                $desi      = $produit->designation;
                                                $dispo      = $produit->dispo;
                                                $idpr      = $produit->id;
                                                $pr        = is_numeric($produit->prix)
                                                                ? number_format($produit->prix, 0, ' ', ' ')
                                                                : 0;
                                            }
                                        }
                                    @endphp

                                    @if($produit)
                                    <div class="gf-product banner-slider-product">

                                        <div class="image">
                                            <a href="#" data-id="{{$bests->id}}" class="data-detail">
                                                <span class="onsale">{{ $pr }} FCFA</span>

                                                <img data-storefront-image src="{{ filled($imgseller) ? asset('storage/'.ltrim($imgseller, '/')) : asset('assets/images/storefront-placeholder.svg') }}"
                                                     style="height:150px;border-radius:10px"
                                                     class="img-fluid"
                                                     alt="">
                                            </a>


                                            @if($dispo == "Oui")

                                            <div class="product-hover-icons">
                                                @if(session('client') == null)
                                                    <a class="active"
                                                       href="{{ route('login_client', ['id'=>$bests->id]) }}">
                                                        <span class="icon_cart_alt"></span>
                                                    </a>
                                                @else

                                                    <a class="active"
                                                       href="{{ route('add_to_cart', ['id'=>$bests->id]) }}">
                                                        <span class="icon_cart_alt"></span>
                                                    </a>


                                                @endif

                                            </div>

                                            @else

                                             <div class="product-hover-icons">

                                               <label style="padding:7px; border-radius:15px; color:white" class="badge badge-warning">{{ __('messages.ndispo') }}</label>

                                            </div>

                                            @endif



                                        </div>

                                        <div class="product-content mb-20">
                                            <div class="product-categories">
                                                 <a href="#" data-id="{{$idpr}}" class="data-detail">{{ \Illuminate\Support\Str::limit($desi, 15, '...') }}</a>
                                            </div>
                                        </div>

                                    </div>
                                    @endif

                                @endforeach

                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

@endif



	<!--=====  End of Best seller slider  ======-->

	<!--=============================================
	=            Blog post slider container         =
	=============================================-->

	<!--=====  End of Blog post slider  ======-->


	<!--=============================================
	=            Brand logo slider         =
	=============================================-->

 <!--=======	<div class="slider brand-logo-slider mb-35">
		<div class="container">
			<div class="row">
				<div class="col-lg-12">
					  blog slider section title

					<div class="section-title">
						<h3>NOS PARTENAIRES</h3>
					</div>

					 End of blog slider section title
				</div>
			</div>

			<div class="row">
				<div class="col-lg-12">
					<!--=======  brand logo wrapper  =======-->


					<!--=======  End of brand logo wrapper
				</div>
			</div>
		</div>
	</div>  =======-->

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


.product-description p{
    line-height:1.8;
    margin-bottom:18px;
    text-align:justify;
}


.bullet-item{
    margin-bottom:10px;
    line-height:1.8;
}


.technical-table{
    border:1px solid #ddd;
    border-radius:8px;
    overflow:hidden;
    margin-top:15px;
}


.technical-row{
    display:flex;
    border-bottom:1px solid #ddd;
    padding:10px;
}


.technical-row:last-child{
    border-bottom:none;
}


.technical-title{
    width:40%;
    font-weight:bold;
}


.technical-value{
    width:60%;
}


@media(max-width:768px){

    .technical-row{
        display:block;
    }


    .technical-title,
    .technical-value{
        width:100%;
    }

}


        .whatsapp { background: #25D366; }
        .facebook { background: #435aa7; }
        .tiktok { background: #000; }


</style>


<script>

function formatDescription(text) {

    if (!text) {
        return '';
    }

        // Créer des paragraphes après les phrases longues
    text = text.replace(/\.\s+/g, ".\n\n");

    // Séparation des titres
    text = text.replace(
        /CARACTÉRISTIQUES TECHNIQUES/gi,
        '\n\nCARACTÉRISTIQUES TECHNIQUES\n\n'
    );


    // Séparer les champs techniques
    let champs = [
        "MARQUE",
        "MODÈLE",
        "TYPE DE PRODUIT",
        "TAILLE DE L'ÉCRAN",
        "SYSTÈME D'EXPLOITATION",
        "MÉMOIRE RAM",
        "STOCKAGE INTERNE",
        "CONNECTIVITÉ",
        "APPLICATIONS COMPATIBLES",
        "UTILISATIONS"
    ];


    champs.forEach(function(champ){

        let regex = new RegExp(champ + "\\s*:", "gi");

        text = text.replace(regex, "\n" + champ + ":");

    });


    // Séparer les ✔
    text = text.replace(/(✔️|✔|✅)/g, "\n$1");


    let lignes = text.split(/\n+/);


    let html = "";

    let tableStarted = false;


    lignes.forEach(function(ligne){

        ligne = ligne.trim();


        if(ligne === ""){
            return;
        }


        // Titre caractéristiques
        if(ligne.toUpperCase() === "CARACTÉRISTIQUES TECHNIQUES"){

            html += `
                <h5 class="fw-bold mt-4 mb-3">
                    CARACTÉRISTIQUES TECHNIQUES
                </h5>

                <div class="technical-table">
            `;

            tableStarted = true;

            return;
        }


        // Tableau caractéristiques
        if(tableStarted && ligne.includes(":")){


            let data = ligne.split(":");


            let titre = data.shift();

            let valeur = data.join(":");


            html += `
                <div class="technical-row">

                    <div class="technical-title">
                        ${titre.trim()}
                    </div>

                    <div class="technical-value">
                        ${valeur.trim()}
                    </div>

                </div>
            `;


            return;

        }


        // Fin tableau
        if(tableStarted && !ligne.includes(":")){

            html += `</div>`;

            tableStarted = false;

        }



        // Gestion des puces
        if(/^(✔️|✔|✅)/.test(ligne)){


            html += `
                <div class="bullet-item">
                    ${ligne}
                </div>
            `;


        }else{


            html += `
                <p>${ligne}</p>
            `;

        }


    });


    if(tableStarted){
        html += `</div>`;
    }


    return html;

}

$(".data-detail").on('click', function (e) {

    e.preventDefault();

    var id = $(this).data('id');

    $.get(@js(route('Produits', ['id' => '__PRODUCT_ID__'])).replace('__PRODUCT_ID__', encodeURIComponent(id)), function (data) {

        const escapeHtml = window.SamassStorefront.escapeHtml;
        const imageUrlFor = window.SamassStorefront.imageUrl;

        // URL du produit
        let productUrl = @js(route('produit.show', ['id' => '__PRODUCT_ID__'])).replace('__PRODUCT_ID__', encodeURIComponent(data.produ.id));

        let imageUrl = imageUrlFor(data.produ.image_produit);

        // Images similaires
        let similairesHtml = '';

        if (Array.isArray(data.similaires) && data.similaires.length > 0) {

            similairesHtml = `

                <div class="mb-3">


                    <div class="row">
            `;

         data.similaires.forEach(function(item) {

            if(item.typefichier === 'Photo') {

                similairesHtml += `
                    <div class="col-lg-3 col-md-3 col-6 mb-3">

                        <a href="${escapeHtml(imageUrlFor(item.img))}"
                           data-lightbox="produit-${data.produ.id}"
                           data-title="${escapeHtml(data.produ.designation)}">

                            <img data-storefront-image src="${escapeHtml(imageUrlFor(item.img))}"
                                 class="img-fluid rounded shadow-sm"
                                 style="
                                    width:100%;
                                    height:90px;
                                    object-fit:cover;
                                    cursor:pointer;
                                    transition:.3s;
                                 "
                                 onmouseover="this.style.transform='scale(1.05)'"
                                 onmouseout="this.style.transform='scale(1)'">

                        </a>

                    </div>
                `;


            } else if(item.typefichier === 'Video') {


                similairesHtml += `
                    <div class="col-lg-3 col-md-3 col-6 mb-3">

                        <video
                            controls
                            class="rounded shadow-sm"
                            style="
                                width:100%;
                                height:90px;
                                object-fit:cover;
                            ">

                            <source src="${escapeHtml(imageUrlFor(item.img))}" type="video/mp4">

                            Votre navigateur ne supporte pas la vidéo.

                        </video>

                    </div>
                `;

            }

        });

            similairesHtml += `
                    </div>
                </div>
            `;
        }

        // Message WhatsApp
        let whatsappMessage =
            "🛍️ " + data.produ.designation + "\n" +
            "💰 Prix : " + data.produ.prix + " FCFA\n" +

            "🔗 Voir ici : " + productUrl;

        // Liens de partage
        let whatsappLink = "https://wa.me/?text=" + encodeURIComponent(whatsappMessage);
        let facebookLink = "https://www.facebook.com/sharer/sharer.php?u=" + encodeURIComponent(productUrl);

        // HTML du modal
        let html = `
            <div class="row">
                <div class="col-lg-5 col-md-6 col-12">
                    <img data-storefront-image src="${escapeHtml(imageUrlFor(data.produ.image_produit))}"
                         class="img-fluid"
                         style="border-radius:10px;object-fit:cover;width:100%;">


                         <div class="mt-3 d-flex gap-2">

                        <a href="tel:+22892613943"
                           class="btn btn-danger w-50">
                            <i class="fa fa-phone"></i> Appeler
                        </a>


                       &nbsp;&nbsp;&nbsp;&nbsp;

                       <a href="https://wa.me/22892613943?text=${encodeURIComponent(
                            "Bonjour, je suis intéressé par votre produit :\n\n" +
                            "🛍️ Produit : " + data.produ.designation + "\n" +
                            "💰 Prix : " + data.produ.prix + " FCFA\n" +

                            "🔗 Voir le produit : " + productUrl
                        )}"
                        target="_blank"
                        class="btn btn-success w-50">

                            <i class="fa-brands fa-whatsapp"></i> WhatsApp

                        </a>

                    </div>
                </div>

                <div class="col-lg-7 col-md-6 col-12">

                    <div class="product-feature-details">

                        <h2 class="product-title mb-3">
                            ${escapeHtml(data.produ.designation)}
                        </h2>

                        <h2 class="product-price mb-3">
                            <span class="discounted-price">
                                ${escapeHtml(data.produ.prix)} FCFA
                            </span>
                        </h2>

                        <div class="product-description mb-4">
                            ${formatDescription(escapeHtml(data.produ.description))}
                        </div>

                        ${similairesHtml}

                        <div class="social-share-buttons mt-4">

                            <h3>{{ __('messages.parp') }}</h3>

                            <ul>

                                <li>
                                    <a href="${whatsappLink}" target="_blank" class="whatsapp">
                                        <i class="fa-brands fa-whatsapp"></i>
                                    </a>
                                </li>

                                <li>
                                    <a href="${facebookLink}" target="_blank" class="facebook">
                                        <i class="fa-brands fa-facebook"></i>
                                    </a>
                                </li>

                                <li>
                                    <a href="#" class="tiktok" data-link="${productUrl}">
                                        <i class="fa-brands fa-tiktok"></i>
                                    </a>
                                </li>

                            </ul>

                            <small id="copy-msg" style="display:none;color:green;">
                                Lien copié ✔
                            </small>

                        </div>

                    </div>

                </div>
            </div>
        `;

        $('#voir').html(html);
        $('#Detailmodal').modal('show');

    });

});

// Copier le lien (TikTok)
$(document).on('click', '.tiktok', function(e) {

    e.preventDefault();

    let link = $(this).data('link');

    navigator.clipboard.writeText(link).then(function() {

        $('#copy-msg').fadeIn().delay(1500).fadeOut();

    });

});
</script>


    <script>
	      const element = document.getElementById('monElement');
          if (element) element.style.width = '200px';
    </script>

@endpush

@endsection
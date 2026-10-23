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


						<!--=======  End of single sidebar  =======-->

					<!--=======  sidebar area  =======-->

					<div class="sidebar-area">
					<!--=======  single sidebar  =======-->

						<div class="sidebar mb-35" style="margin-top:35px;">
							<h3 class="sidebar-title" style="text-align:center">{{ __('messages.fcat') }}</h3>
							<form action="{{route('articles-par-categorie')}}" method="post"  enctype="multipart/form-data">
							{{csrf_field()}}
							<div class="login-form">
								<div class="row">
									<div class="col-md-12 col-12 mb-10">
                                   <select class="nice-select" style="width:102%;text-align:center" name="categ" required >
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

						<div class="sidebar mb-30">
							<h3 class="sidebar-title">{{ __('messages.catpr') }}</h3>
							<ul class="product-categories">
						<!--=======  single sidebar  =======-->

						@foreach($cat as $cats)


							<li><a class="active" href="">{{$cats->libelle}}</a></li>


					     @endforeach
							</ul>
						</div>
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

					<div class="shop-product-wrap grid row no-gutters mb-35">

						@foreach($prod as $prods)
						<div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12">
							<!--=======  Grid view product  =======-->

							<div class="gf-product shop-grid-view-product">

							    @if($prods->dispo == "Oui")

								<div class="image">
									<a href="{{route('add_to_cart',['id'=>$prods->id])}}">
										<img data-storefront-image src="{{ filled($prods->image_produit) ? asset('storage/'.ltrim($prods->image_produit, '/')) : asset('assets/images/storefront-placeholder.svg') }}" class="img-fluid" style="width:300px;height:225px; border-radius: 10px !important">
									</a>
										<div class="product-hover-icons">
									@if( session('client') ==  null )
										  <a class="active" href="{{route('login_client', ['id'=>$prods->id])}}" data-tooltip="{{ __('messages.apan') }}"> <span class="icon_cart_alt"></span></a>
									  @else
										<a class="active" href="{{route('add_to_cart',['id'=>$prods->id])}}" data-tooltip="{{ __('messages.apan') }}"> <span class="icon_cart_alt"></span></a>
									  @endif
										</div>
								</div>

								@else

								 <div class="image">
									<a @if($prods->dispo == "Oui")  href="{{route('add_to_cart',['id'=>$prods->id])}}" @endif >
										<img data-storefront-image src="{{ filled($prods->image_produit) ? asset('storage/'.ltrim($prods->image_produit, '/')) : asset('assets/images/storefront-placeholder.svg') }}" class="img-fluid" style="width:300px;height:225px; border-radius: 10px !important">
									</a>

									 <div class="product-hover-icons">

                                               <label style="padding:7px; border-radius:15px; color:white" class="badge badge-warning">{{ __('messages.ndispo') }}</label>

                                     </div>

								</div>


								@endif


								<div class="product-content">
								@php

								  $lang = app()->getLocale();

								      $catlib =  DB::table('categorie')->where('id', $prods->categorie_id)->value("libelle_$lang");

								     $pr =  number_format($prods->prix, 0, ' ', ' ');

								@endphp
									<div class="product-categories">
										<a href=""></a>
										<a href="">{{$catlib}}</a>
									</div>
									<h3 class="product-title"><a href="{{route('add_to_cart',['id'=>$prods->id])}}">{{$prods->designation}}</a></h3>
									<div class="price-box">

									<span class="discounted-price">{{$pr}} FCFA</span>


									</div>
								</div>

							</div>

							<!--=======  End of Shop list view product  =======-->
						</div>
						@endforeach
					</div>

					<!--=======  End of Grid list view  =======-->

					<!--=======  Pagination container  =======-->

					@if ($prod->links() != "")
					<div class="pagination-container">
						<div class="container">
							<div class="row">
								<div class="col-lg-12">
									<!--=======  pagination-content  =======-->

									<div class="pagination-content text-center" style="text-align:center">
										<ul style="text-align:center">
											{{ $prod->links() }}

										</ul>
									</div>

									<!--=======  End of pagination-content  =======-->
								</div>
							</div>
						</div>
					</div>
					@endif

					<!--=======  End of Pagination container  =======-->

				</div>
			</div>
		</div>
	</div>

	<!--=====  End of Shop page container  ======-->

	@push('scripts')




   @endpush


@endsection
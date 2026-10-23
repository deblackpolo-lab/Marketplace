@extends('layout')
@section('title','Mon compte ')
@section('description','Mon compte')
@section('content')





    <div class="breadcrumb-area mb-50">
		<div class="container">
			<div class="row">
				<div class="col">
					<div class="breadcrumb-container">
						<ul>
							<li><a href="index.html"><i class="fa fa-home"></i> {{ __('messages.acc') }}</a></li>
							<li class="active">{{ __('messages.dcom') }}</li>
						</ul>
					</div>
				</div>
			</div>
		</div>
	</div>

	<!--=====  End of breadcrumb area  ======-->

	<!--=============================================
	=            My account page section         =
	=============================================-->

	<div class="my-account-section section position-relative mb-50 fix">
		<div class="container">
			<div class="row">
				<div class="col-12">

					<div class="row">
						@php
						$profil = DB::table('client')->where('id', $idcli)->first()->profil;
						@endphp
						<!-- My Account Tab Menu Start -->
						<div class="col-lg-3 col-12">
						<div class="myaccount-tab-menu nav" role="tablist">
								<a href="{{route('compte')}}"  ><i class="fa fa-dashboard"></i> {{ __('messages.tabor') }}</a>

								<a href="{{route('client_commande')}}" ><i class="fa fa-cart-arrow-down"></i> {{ __('messages.mcomm') }}</a>

								<a href="{{route('paiement_commande_client')}}" ><i class="fa fa-money"></i> {{ __('messages.mpaie') }}</a>

								<a href="{{route('detail_compte')}}" class="active" ><i class="fa fa-user"></i> {{ __('messages.dcom') }}</a>

								<a href="#" data-tooltip="Quick view" data-toggle="modal" data-target="#quick-view-modal-container"> <i class="fa fa-sign-out"></i> {{ __('messages.deconn') }} </a>

							</div>
						</div>
						<!-- My Account Tab Menu End -->

						<!-- My Account Tab Content Start -->
						<div class="col-lg-9 col-12">
							<div class="tab-content" id="myaccountContent">
								<!-- Single Tab Content Start -->
								<div class="tab-pane fade show active"  role="tabpanel">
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
									<div class="myaccount-content">

									<h3>{{ __('messages.dcom') }}</h3>

					<div class="account-details-form">
											<form action="{{route('savePost')}}" method="post">
												{{csrf_field()}}
												<div class="row">
													<div class="col-lg-6 col-12 mb-30">
														<input id="first-name" name="nom" value="{{$client->nom}}" type="text">
													</div>

													<div class="col-lg-6 col-12 mb-30">
														<input id="last-name" name="prenom" value="{{$client->prenom}}" type="text">
													</div>

													<div class="col-12 mb-30">
														<input id="display-name"name="adresse" value="{{$client->adresse}}" type="text">
													</div>

													<div class="col-12 mb-30">
														<input id="email" name="email" value="{{$client->email}}" type="email" readOnly>
													</div>

													<div class="col-12 mb-30">
														<h4>{{ __('messages.chmp') }}</h4>
													</div>

													<div class="col-12 mb-30">
														<input id="current-pwd" name="oldpassword" placeholder="{{ __('messages.mpa') }}" type="password">
													</div>

													<div class="col-lg-6 col-12 mb-30">
														<input id="new-pwd" name="newpassword" placeholder="{{ __('messages.nmp') }} " type="password">
													</div>

													<div class="col-lg-6 col-12 mb-30">
														<input id="confirm-pwd" name="confirmpass" placeholder="{{ __('messages.cmdp') }}" type="password">
													</div>

													<div class="col-12">
														<button class="register-button mt-0">{{ __('messages.modin') }}</button>
													</div>

												</div>
											</form>
										</div>									</div>
								</div>
								<!-- Single Tab Content End -->

								<!-- Single Tab Content Start -->

								<!-- Single Tab Content End -->
							</div>
						</div>
						<!-- My Account Tab Content End -->
					</div>

				</div>
			</div>
		</div>
	</div>


      <div class="modal fade quick-view-modal-container"  id="quick-view-modal-container" tabindex="-1" role="dialog"
		aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered" role="document">
			<div class="modal-content modal-sm">

				<div class="modal-body">
					 {{ __('messages.mdecon') }}
				</div>
				 <div class="modal-footer bg-whitesmoke br" style="background-color:#ffffff" >
                  <button type="button" class=" btn btn-light" data-dismiss="modal"> {{ __('messages.mnoo') }}</button>
                      <form action="{{route('Deconnexion_client')}}" method="post" style="display: inline">
                        {{csrf_field()}}

                      <button type="submit" class="register-button mt-0"> {{ __('messages.mye') }}</button>

            </form>
              </div>
			</div>

		</div>
	</div>





   @push('scripts')




    @endpush


@endsection
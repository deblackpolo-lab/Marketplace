@extends('layout_admin')
@section('title','Autorisations ')
@section('description','Autorisations')
@section('content')
	<!--=====  End of breadcrumb area  ======-->

	<!--=============================================
	=            My account page section         =
	=============================================-->

	<div class="my-account-section section position-relative mb-50 fix">
		<div class="container">
			<div class="row">
				<div class="col-12">

					<div class="row">

						<!-- My Account Tab Menu Start -->
						<div class="col-lg-3 col-12">
							<div class="myaccount-tab-menu nav" role="tablist">
								<a href="{{route('Accueil_admin')}}"  ><i class="fa fa-dashboard"></i>
									Tableau de bord</a>

								<a href="{{route('Nouvelle_information')}}"  ><i class="fa fa-edit"></i> Enregistrer information</a>
								<a href="{{route('nouveau_fournisseur')}}"><i class="fa fa-edit"></i> Nouveau fournisseur </a>
								<a href="{{route('Nouveau_categorie')}}" ><i class="fa fa-edit"></i> Enregistrer catégorie</a>

								<a href="{{route('Nouveau_produit')}}" ><i class="fa fa-edit"></i> Enregistrer produit</a>

								<a href="{{route('Liste_information')}}" ><i class="fa fa-info"></i> Liste des informations</a>

								<a href="{{route('Liste_categorie')}}"  ><i class="fa fa-map-marker"></i> Liste des catégories</a>

								<a href="{{route('Liste_produit')}}"   ><i class="fa fa-shopping-bag"></i> Liste des produits</a>

								<a href="{{route('liste_client')}}" ><i class="fa fa-users"></i> Liste des clients</a>

								<a href="{{route('liste_commande')}}" ><i class="fa fa-cart-arrow-down"></i> Liste des commandes</a>

								<a href="{{route('liste_transaction')}}" ><i class="fa fa-money"></i> Liste des transactions</a>

								<a href="{{route('permissions')}}" class="active" ><i class="fa fa-password"></i>Autorisation</a>

								<a href="#" data-tooltip="Quick view" data-toggle="modal" data-target="#quick-view-modal-container"> <i class="fa fa-sign-out"></i> Déconnexion </a>

							</div>
						</div>
						<!-- My Account Tab Menu End -->

						<!-- My Account Tab Content Start -->
						<div class="col-lg-9 col-12">
							<div class="tab-content" id="myaccountContent">
								<!-- Single Tab Content Start -->
								<div class="tab-pane fade show active"  role="tabpanel">
									<div class="myaccount-content">
										<h3>Autorisations</h3>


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

                              <div class="main-container container-fluid">

			         @php

						  $idrole = DB::table('permission')->where('id',$idpermission)->first()->role_id;

						@endphp


					<div class="row">
					<div class="col-lg-12">
						<div class="card custom-card overflow-hidden">
							<div class="card-body" style="margin:30px">

							<form class="needs-validation" action="{{route('modifpermissionPost', ['id'=> $idpermission])}}" method="post" >

								   {{csrf_field()}}

                                      <div class="form-group ">

											<div class="custom-control custom-radio">
												<input type="radio" class="custom-control-input" id="feedback111" name="role" value="{{ $idrole }}" checked>
												<label class="custom-control-label" for="feedback111">  {{ DB::table('role')->where('id',$idrole)->first()->lib }} </label>
											</div>

											 <hr>

												<div class="custom-control custom-checkbox">
														<input type="checkbox" class="custom-control-input" id="Tout" name="Tout"  onclick="selectAll(this)" >
														<label class="custom-control-label" for="Tout" > Tout sélectionner </label>
												</div>

										</div>



												<div class="table-responsive">
												<table class="table table-bordered mg-b-0">
													 <thead>
														 <tr >

															 <th  >Pages</th>
															 <th  >Permissions</th>

															</tr>
													</thead>
													<tbody>


								   @foreach($vue as $key => $vues)

								     @php


										  $veri1 = DB::table('ligne_permission')->where('permission_id',$idpermission)->where('vue_id',$vues->id)->first();


									   @endphp

									<tr>

									  <td class="center">

											<div class="col">

													<div class="custom-control custom-checkbox">
													  <input type="checkbox" class="custom-control-input" name="vu[{{$key}}]" value="{{ $vues->id }}"  id="{{ $vues->id }}" @if($veri1) checked @endif >
													   <label class="custom-control-label" for="{{ $vues->id }}" > {{ $vues->lib }} </label>
													</div>

											  </div>

									  </td>
									  <td>

										  @foreach($typepermission as $typepermissions)

											@php

												$veri2 = DB::table('ligne_permission')->where('permission_id',$idpermission)->where('vue_id',$vues->id)->where('typepermission_id',$typepermissions->id)->first();

											  @endphp

											<div class="col">

												<div class="custom-control custom-checkbox">
												  <input type="checkbox" class="custom-control-input" name="typerm[{{$key}}][]" value="{{ $typepermissions->id }}"  id="checktyp[{{$vues->id}}][{{$typepermissions->id}}]" @if($veri2) checked @endif >
												   <label class="custom-control-label" for="checktyp[{{$vues->id}}][{{$typepermissions->id}}]" > {{ $typepermissions->lib }} </label>
												</div>

											  </div>

										@endforeach

									  </td>

									</tr>

									@endforeach

													</tbody>
												</table>


											</div>

										   </br>

						     <a href="{{route('permissions')}}" class="btn btn-danger float-right" type="button"> Annuler </a>

						      <button class="btn btn-primary" type="submit"> Valider </button>

                          </form>


							</div>
						</div>
					</div>
				</div>


			</div>


									</div>
								</div>
								<!-- Single Tab Content End -->

								<!-- Single Tab Content Start -->

								<!-- Single Tab Content End -->
							</div>
							<!--=======  Pagination container  =======-->



					<!--=======  End of Pagination container  =======-->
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
					Voulez-vous vraiment vous déconnecter ?
				</div>
				 <div class="modal-footer bg-whitesmoke br" style="background-color:#ffffff" >
                  <button type="button" class=" btn btn-light" data-dismiss="modal">Non</button>
                      <form action="{{route('Deconnexion')}}" method="post" style="display: inline">
                        {{csrf_field()}}

                      <button type="submit" class="btn btn-success">Oui</button>

            </form>
              </div>
			</div>

		</div>
	</div>

@push('scripts')

          <script>

	    function selectAll (ch) {

			var tab = document.getElementsByTagName("input");

			for (var i = 0; i < tab.length; i++) {

				if (tab[i].type == "checkbox")

				   tab[i].checked = ch.checked;

			}

		}

	</script>

@endpush

@endsection
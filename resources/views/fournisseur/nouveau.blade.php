@extends('layout_admin')
@section('title','Fournisseur ')
@section('description','Nouveau fournisseur')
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

								<a href="{{route('nouveau_fournisseur')}}" class="active" ><i class="fa fa-edit"></i> Nouveau fournisseur </a>

								<a href="{{route('Nouveau_categorie')}}" class="" ><i class="fa fa-edit"></i> Enregistrer catégorie</a>

								<a href="{{route('Nouveau_produit')}}" ><i class="fa fa-edit"></i> Enregistrer produit</a>

								<a href="{{route('Liste_information')}}" ><i class="fa fa-info"></i> Liste des informations</a>

								<a href="{{route('Liste_categorie')}}" ><i class="fa fa-map-marker"></i> Liste des catégories</a>

								<a href="{{route('Liste_produit')}}" ><i class="fa fa-shopping-bag"></i> Liste des produits</a>

								<a href="{{route('liste_client')}}" ><i class="fa fa-users"></i> Liste des clients</a>

								<a href="{{route('liste_commande')}}" ><i class="fa fa-cart-arrow-down"></i> Liste des commandes</a>

								<a href="{{route('liste_transaction')}}" ><i class="fa fa-money"></i> Liste des transactions</a>

								<a href="#" data-tooltip="Quick view" data-toggle="modal" data-target="#quick-view-modal-container"> <i class="fa fa-sign-out"></i> Déconnexion </a>

							</div>
						</div>
						<!-- My Account Tab Menu End -->

						<!-- My Account Tab Content Start -->
						<div class="col-lg-9 col-12">
							<div class="tab-content" id="myaccountContent">
								<!-- Single Tab Content Start -->
								<div class="tab-pane fade show active" id="dashboad" role="tabpanel">
									<div class="myaccount-content">
										<h3>Nouveau fournisseur</h3> <span><a class="pull-right" href="{{route('liste_des_fournisseurs')}}" style="color:red;font-size:15px;">Voir la liste des fournisseurs</a></span>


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

					<!-- Login Form s-->
						<form action="{{route('nouveau_fouPost')}}" method="post"  enctype="multipart/form-data">
                        {{csrf_field()}}
						<div class="login-form">


							<div class="row">
								<div class="col-md-6 col-12 mb-10">
								 <label>Profil <font color="red">*</font></label>
                                   <select class="nice-select" style="width:100%" name="profile" name="id" required >
                                      <option value="Personne physique"> Personne physique </option>
                                      <option value="Personne morale"> Personne morale </option>
                                   </select>
								</div>
								<div class="col-md-6 col-12 mb-20" id="raison_sociale">
									<label>Nom complet | Raison sociale <font color="red"></font></label>
									<input class="mb-0" type="text" name="raison_sociale"  value="{{ old('raison_sociale') }}" style="text-transform: uppercase" placeholder="" >
								</div>

								<div class="col-md-6 mb-20">
									<label>Email <font color="red">*</font></label>
									<input class="mb-0" type="email" name="email" value="{{ old('email') }}" placeholder="Entrer l' email" required>
								</div>

								<div class="col-md-6 mb-20">
									<label>Logo <font color="red">*</font></label>
									<input class="mb-0" type="file" name="tof" required >
								</div>

								<div class="col-md-6 mb-20">
									<label>Téléphone <font color="red">*</font></label>
									<input class="mb-0" type="text" name="tel" value="{{ old('tel') }}" placeholder="Entrer le numéro de téléphone " required>
								</div>

								<div class="col-md-6 mb-20">
									<label>Adresse <font color="red">*</font></label>
									<input class="mb-0" type="text" name="adresse" value="{{ old('adresse') }}" placeholder="Entrer l'adresse" required>
								</div>

								<div class="col-md-12">
									<button type="submit" class="register-button mt-3">Enregistrer</button>
								</div>

							</div>
						</div>

					</form>


									</div>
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



@endpush

@endsection
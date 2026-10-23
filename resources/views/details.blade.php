@extends('layout_admin')
@section('title','Commandes ')
@section('description','Détails commande')
@section('content')

	 <div class="breadcrumb-area mb-50">
		<div class="container">
			<div class="row">
				<div class="col">
					<div class="breadcrumb-container">
						<ul>
							<li><a href="{{route('Accueil_admin')}}"><i class="fa fa-home"></i> Accueil</a></li>
							<li class="active">Détails commande</li>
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

						<!-- My Account Tab Menu Start -->
						<div class="col-lg-3 col-12">
							<div class="myaccount-tab-menu nav" role="tablist">
								<a href="{{route('Accueil_admin')}}"  ><i class="fa fa-dashboard"></i>
									Tableau de bord</a>

								<a href="{{route('Nouvelle_information')}}"  ><i class="fa fa-edit"></i> Enregistrer information</a>

								<a href="{{route('Nouveau_categorie')}}" ><i class="fa fa-edit"></i> Enregistrer catégorie</a>

								<a href="{{route('Nouveau_produit')}}" ><i class="fa fa-edit"></i> Enregistrer produit</a>

								<a href="{{route('Liste_information')}}" ><i class="fa fa-info"></i> Liste des informations</a>

								<a href="{{route('Liste_categorie')}}"  ><i class="fa fa-map-marker"></i> Liste des catégories</a>

								<a href="{{route('Liste_produit')}}"   ><i class="fa fa-shopping-bag"></i> Liste des produits</a>

								<a href="{{route('liste_client')}}" ><i class="fa fa-users"></i> Liste des clients</a>

								<a href="{{route('liste_commande')}}" class="active" ><i class="fa fa-cart-arrow-down"></i> Liste des commandes</a>

								<a href="{{route('liste_transaction')}}" ><i class="fa fa-money"></i> Liste des transactions</a>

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
										<h3>Détails commande</h3>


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

                     <div class="cart-table table-responsive mb-40">
						<table class="table">
								<thead>
									<tr>
										<th class="text-center">N°</th>
										<th class="text-center">Produit</th>

										<th class="text-center">Prix unitaire</th>
										<th class="text-center">Quantité</th>



									</tr>
								</thead>
								<tbody>

								@foreach($deta as $detas)


                                @php

										$lang = app()->getLocale();

										$prod = DB::table('produit')
											->select(
												'id',
												DB::raw("designation_$lang as designation"),
												DB::raw("description_$lang as description"),
												'image_produit',
												'categorie_id',
												'prix',
												'etat_pub',
												'etat_dispo'
											)
											->where('id',$detas->produit_id)

											->first();

										    $desi = $prod->designation;

											$pp = $prod->prix;

                                   $tot = DB::table('ligne_commande')->where('commande_id', $idcmde)->get()->sum('somligne');

								@endphp

									<tr>
									    <td class="text-center"><span>{{$loop->iteration}}</span></td>

										 <td class="text-center"><span>{{$desi}}</span></td>

										 <td class="text-center"><span>{{$pp}} FCFA </span></td>

										  <td class="text-center"><span>{{$detas->qte}} </span></td>


									</tr>



								@endforeach

								<tr>
									    <td class="text-center"><span></span></td>

										 <td class="text-center"><span> </span></td>

										 <td class="text-center"><span> Total : </span></td>

										 <td class="text-center"><span> <strong>{{$tot}} FCFA </strong> </span></td>

									</tr>

								</tbody>
							</table>
						</div>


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


			   <div class="modal fade" id="Supprimermodal" >
          <div class="modal-dialog" role="document">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLabel">Suppression </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
              <div class="modal-body">
                Voulez-vous vraiment supprimer ce produit ?
              </div>
              <div class="modal-footer bg-whitesmoke br" style="background-color:#ffffff" id="delete">

              </div>
            </div>
          </div>
        </div>

	   @push('scripts')

	     <script>
        $(".data-supprimer").on('click', function () {
                var id=$(this).data('id');
                $.get(location.origin+'/Produits/'+id, function (data) {
                  var html = `
            <button type="button" class=" btn btn-light" data-dismiss="modal">Non</button>
                      <form action="{{route('SupprimerproPost')}}" method="post" style="display: inline">
                        {{csrf_field()}}
                      <input type="hidden" value="`+data.produ.id+`" name="id" >
                      <button type="submit" class="btn btn-success">Oui</button>

            </form>`
            ;
            $('#delete').html('').append(html);
          })
          $('#Supprimermodal').modal();
        });
    </script>

@endpush

@endsection
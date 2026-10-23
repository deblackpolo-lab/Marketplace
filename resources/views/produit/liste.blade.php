@extends('layout_admin')
@section('title','Produit ')
@section('description','Liste des produits')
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

								<a href="{{route('Liste_produit')}}" class="active"  ><i class="fa fa-shopping-bag"></i> Liste des produits</a>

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
								<div class="tab-pane fade show active"  role="tabpanel">
									<div class="myaccount-content">
										<h3>Liste des produits</h3>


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

    <table class="table table-bordered table-striped" id="produitsTable">

        <thead class="thead-dark">
            <tr>
                <th class="text-center">N°</th>
                <th class="text-center">Image</th>
                <th class="text-center">Désignation EN</th>
                <th class="text-center">Désignation FR</th>
                <th class="text-center">Disponibilité</th>
                <th class="text-center">Actions</th>
            </tr>
        </thead>

        <tbody>

            @foreach($prod as $prods)

             @php

                 $today = date('Y-m-d');

                  \Illuminate\Support\Facades\DB::table('produit')->where('id', $prods->id)->update(

                    [

                        'dateent' =>  $today ,

                         'statent' => 'Nouveau' ,

                    ]);

                    $prods = \Illuminate\Support\Facades\DB::table('produit')->where('id', $prods->id)->first();

             @endphp

                <tr>

                    <td class="text-center">{{ $loop->iteration }}</td>

                    <td class="text-center">
                        <img src="{{ asset('storage/'.$prods->image_produit) }}"
                             style="height:60px;width:60px;object-fit:cover;border-radius:5px">
                    </td>

                    <td>{{ $prods->designation_en }}</td>

                    <td>{{ $prods->designation_fr }}</td>

                    <td class="text-center">
                        @if($prods->dispo=="Oui")

                            <span class="badge badge-success p-2">
                                {{ $prods->dispo }}
                            </span>

                        @else

                            <span class="badge badge-danger p-2">
                                {{ $prods->dispo }}
                            </span>

                        @endif
                    </td>

                    <td class="text-center">

                        <a href="{{ route('nouveau_photo',['id'=>$prods->id]) }}"
                           class="btn btn-warning btn-sm"
                           data-toggle="tooltip"
                           title="Ajouter images similaires">

                            <i class="fa fa-image"></i>

                        </a>

                        <a href="{{ route('liste_photo',['id'=>$prods->id]) }}"
                           class="btn btn-info btn-sm"
                           data-toggle="tooltip"
                           title="Images similaires">

                            <i class="fa fa-list"></i>

                        </a>

                        <a href=""
                           class="btn btn-success btn-sm"
                           data-toggle="tooltip"
                           title="Offre sur le produit">

                            <i class="fa fa-bell"></i>

                        </a>

                        <a href="{{ route('modification_produit',['id'=>$prods->id]) }}"
                           class="btn btn-primary btn-sm"
                           data-toggle="tooltip"
                           title="Modifier">

                            <i class="fa fa-edit"></i>

                        </a>

                        <a href="#"
                           class="btn btn-danger btn-sm data-supprimer"
                           data-id="{{ $prods->id }}"
                           data-toggle="tooltip"
                           title="Supprimer">

                            <i class="fa fa-trash"></i>

                        </a>

                    </td>

                </tr>

            @endforeach

        </tbody>

    </table>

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

     <script>


    $(document).ready(function () {

    $('#produitsTable').DataTable({

        responsive: true,
        pageLength: 10,
        ordering: true,
        searching: true,

        lengthMenu: [
            [10,25,50,100,-1],
            [10,25,50,100,"Tous"]
        ],

        language: {
            search: "🔍 Recherche :",
            lengthMenu: "Afficher _MENU_ lignes",
            info: "Affichage de _START_ à _END_ sur _TOTAL_ produits",
            infoEmpty: "Aucun produit disponible",
            infoFiltered: "(filtré sur _MAX_ produits)",
            zeroRecords: "Aucun résultat trouvé",
            emptyTable: "Aucune donnée disponible",
            paginate: {
                first: "Premier",
                last: "Dernier",
                next: "Suivant",
                previous: "Précédent"
            }
        }

    });

});

 </script>

@endpush

@endsection
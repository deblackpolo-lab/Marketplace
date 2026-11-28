<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use PDF;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use App\Mail\ContactMail;

class AuthentificationController extends Controller

{
    //

	function contact (){
        return view ('contact-us');
    }


	public function envoi(Request $request) {

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'comment' => 'required|string',
        ]);

		$emailadmin = 'admin@gmail.com';

        Mail::to($emailadmin)->send(new ContactMail($validated));

        return response()->json([
            'status' => 'success',
            'message' => 'Votre message a été envoyé avec succès.'
        ]);

    }

    function faccmde($id)
    {

		 if(session('client')== null) {
            return redirect('/client');
        }

        $facture = DB::table('commande')->where('id',$id)->first();

		$ligne = DB::table('ligne_commande')->where('commande_id',$id)->get();


        $pdf = PDF::loadView('facture_commande', [

            'idcmde' => $id,

            'ligne' => $ligne,

			'facture' => $facture,


		]);

        return $pdf->stream();

    }


    function resetpass ($id) {
        abort(403, __('authstage16.unavailable'));
    }


    function reset ($id) {
        abort(403, __('authstage16.unavailable'));
    }

    function verifier (Request $request){
        abort(403, __('authstage16.unavailable'));
    }


    function pass () {
        abort(403, __('authstage16.unavailable'));
    }



    function Voirtraitement ($id) {

        $commande= DB::table('commande')->where('id',$id)->first();
        return [
            'commde' => $commande,
        ];
    }



    function somptesave (){
        abort(403, __('authstage16.unavailable'));
    }


    function moncompte() {

        if(session('client')== null) {
            return redirect('/client');
        }

        $idcli =  session('client')->id;

        return view('compte',[

            'idcli' => $idcli,

        ]);

    }


    function clt_paie() {

        if(session('client')== null) {
            return redirect('/client');
        }

        $idcli =  session('client')->id;

        $paie = DB::table('transaction')->where('client_id', $idcli)->where('status', 'Terminé')->orderBydesc('id')->get();

        return view('paiement_client_commande',[

            'paie' => $paie,
            'idcli' => $idcli,

        ]);
    }



	function clt_cmde() {

        if(session('client')== null) {
            return redirect('/client');
        }

        $idcli =  session('client')->id;

        $cmde = DB::table('commande')->where('client_id', $idcli)->orderBydesc('id')->get();

        return view('client_commande',[

            'cmde' => $cmde,
            'idcli' => $idcli,

        ]);
    }



    function detcpte() {

        if(session('client')== null) {
            return redirect('/client');
        }

        $idcli =  session('client')->id;

        $client = DB::table('client')->where('id', $idcli)->first();

        return view('detail_compte',[

            'client' => $client,
			'idcli' => $idcli,

        ]);
    }


    function det($id) {

        if(session('user')== null) {
            return redirect('/admin');
        }

        $deta = DB::table('ligne_commande')->where('commande_id', $id)->get();

        return view('details',[

            'deta' => $deta,

            'idcmde' => $id,

        ]);
    }


    function detclt($id) {

       if(session('client')== null) {
            return redirect('/client');
        }

        $deta = DB::table('ligne_commande')->where('commande_id', $id)->get();

        return view('commande_details_client',[

            'deta' => $deta,

            'idcmde' => $id,

        ]);
    }

    function liste_cli() {

        if(session('user')== null) {
            return redirect('/admin');
        }

        $cli = DB::table('client')->where('profil', 'Client')->orderBy('nom')->get();

        return view('liste_client',[

            'cli' => $cli,

        ]);
    }



    function liste_cmde() {

        if(session('user')== null) {
            return redirect('/admin');
        }

        $cmde = DB::table('commande')->orderBydesc('id')->paginate(7);

        return view('liste_commande',[

            'cmde' => $cmde,

        ]);
    }


    function liste_tran() {

        if(session('user')== null) {
            return redirect('/admin');
        }

        $paie = DB::table('transaction')->orderBydesc('id')->paginate(7);

        return view('liste_transaction',[

            'paie' => $paie,

        ]);
    }



	function confirm ($id) {
        abort(403, __('authstage16.unavailable'));
    }



	function confirmpost (Request $request) {
        abort(403, __('authstage16.unavailable'));
    }



	function moncompte2() {

        if(session('client')== null) {
            return redirect('/client');
        }

        $idcli =  session('client')->id;

        return view('tableau-de-bord',[

            'idcli' => $idcli,

        ]);

    }



    function enregistrerclient (Request $request){
        abort(403, __('authstage16.unavailable'));
    }



    function accueil()
    {


        $lang = app()->getLocale();

                $cat = DB::table('categorie')
                ->join('produit', 'categorie.id', '=', 'produit.categorie_id')
                ->where('produit.etat_pub', 'Publié')
                ->where('produit.dispo', 'Oui')
                ->select(
                    'categorie.id',
                    DB::raw("libelle_$lang as libelle"),
                    'image_categorie'
                )
                ->distinct()
                ->orderBy("libelle_$lang") // tri dynamique selon la langue
                ->limit(9)
                ->get();


        $categorie = DB::table('categorie')
            ->whereExists(function ($query) {
                $query->selectRaw('1')->from('produit')
                    ->whereColumn('produit.categorie_id', 'categorie.id')
                    ->where('produit.etat_pub', 'Publié')->where('produit.dispo', 'Oui');
            })
            ->select(
                'id',
                DB::raw("libelle_$lang as libelle"),
                'image_categorie'
            )
            ->orderBy("libelle_$lang")
            ->get();


        $produit = DB::table('produit')
            ->select(
                'id',
                DB::raw("designation_$lang as designation"),
                DB::raw("description_$lang as description"),
                'image_produit',
                'categorie_id',
                'prix',
                'dateent',
                'statent',
                'etat_dispo'
            )
            ->where('etat_pub', 'Publié')
            ->where('dispo', 'Oui')
            ->whereRaw("designation_$lang REGEXP '^[A-Ha-h]'")

            ->orderByDesc('id')
            ->get();


        $produito = DB::table('produit')
            ->select(
                'id',
                DB::raw("designation_$lang as designation"),
                DB::raw("description_$lang as description"),
                'image_produit',
                'categorie_id',
                'prix',
                 'dateent',
                'statent',
                'etat_dispo'
            )
            ->where('etat_pub', 'Publié')
            ->where('dispo', 'Oui')
            ->whereRaw("designation_$lang REGEXP '^[I-Pi-p]'")

            ->orderByDesc('id')
            ->get();


        $produitoo = DB::table('produit')
            ->select(
                'id',
                DB::raw("designation_$lang as designation"),
                DB::raw("description_$lang as description"),
                'image_produit',
                'categorie_id',
                'prix',
                 'dateent',
                'statent',
                'etat_dispo'
            )
            ->where('etat_pub', 'Publié')
            ->where('dispo', 'Oui')
            // Include numeric/accented names without overlapping the first two carousels.
            ->whereRaw("designation_$lang NOT REGEXP '^[A-Pa-p]'")
            ->orderByDesc('id')
            ->get();


        // The legacy counter remains a counter; public cards may resolve only published products.
        $best = DB::table('seller')->where('qte_vendu', '>=', 1)
            ->whereIn('produit_id', DB::table('produit')->select('id')->where('etat_pub', 'Publié'))
            ->get();

        $fou = DB::table('client')->where('profil', 'Vendeur')->get();


        return view('accueil', [


            'categorie' => $categorie,
            'cat' => $cat,
            'produit' => $produit,
            'produito' => $produito,
            'produitoo' => $produitoo,
            'best' => $best,
            'fou' => $fou,


            ]);
    }


    function login () {
        abort(403, __('authstage16.unavailable'));
    }


    function loginclient () {
        abort(403, __('authstage16.unavailable'));
    }


    function logclient ($id) {
        abort(403, __('authstage16.unavailable'));
    }


    function reg () {
        abort(403, __('authstage16.unavailable'));
    }


    function Connecter (Request $request){
        abort(403, __('authstage16.unavailable'));
    }


    function Connecterclient (Request $request){
        abort(403, __('authstage16.unavailable'));
    }


    function Conclient (Request $request){
        abort(403, __('authstage16.unavailable'));
    }


    function accueil_admin () {

        if(session('user')== null) {
            return redirect('/');
        }

        $cmd = DB::table('commande')->get()->count();

        $scmd = DB::table('ligne_commande')->get()->sum('somligne');

        $scmdt = DB::table('ligne_commande')->where('etat1', 'Traitée')->get()->sum('somligne');

        $scmdnt = DB::table('ligne_commande')->where('etat1', 'Non traitée')->get()->sum('somligne');

        $cmdtr = DB::table('commande')->where('etat1', 'Traitée')->get()->count();

        $cmdntr = DB::table('commande')->where('etat1', 'Non traitée')->get()->count();

        $tptem = DB::table('transaction')->where('status', 'Terminé')->get()->sum('montant');

        $tpatm = DB::table('transaction')->where('status', 'En attente')->get()->sum('montant');

        $tpaiem = DB::table('transaction')->get()->sum('montant');

        $pt = DB::table('transaction')->where('status', 'Terminé')->get()->count();

        $pa = DB::table('transaction')->where('status', 'En attente')->get()->count();

        $tp = DB::table('transaction')->get()->count();

        $tcli = DB::table('client')->where('profil', 'Client')->get()->count();

        $tfou = DB::table('client')->where('profil', 'Vendeur')->get()->count();

        $tpro = DB::table('produit')->get()->count();


        return view('accueil_admin', [

            'cmd' => $cmd,
            'scmd' => $scmd,
            'cmdtr' => $cmdtr,
            'cmdntr' => $cmdntr,
            'scmdt' => $scmdt,
            'scmdnt' => $scmdnt,
            'tptem' => $tptem,
            'tpatm' => $tpatm,
            'tpaiem' => $tpaiem,
            'tp' => $tp,
            'pt' => $pt,
            'pa' => $pa,
            'tcli' => $tcli,
            'tfou' => $tfou,
            'tpro' => $tpro,

            ]);

    }



    function deconnecter() {
        abort(403, __('authstage16.unavailable'));
    }


    function deconnecterclt() {
        abort(403, __('authstage16.unavailable'));
    }
	function mespub()
    {
		if(session('client')== null) {
            return redirect('/');
        }
		$idcli = session('client')->id;
        $prod = DB::table('produit')->where('client_id', $idcli)->paginate(5);


        return view('mes_pub', [

            'prod' => $prod,
            'idcli' => $idcli,

            ]);
    }

	function supprimer () {

        $id=request('id');


        $veri = DB::table('offre')->where('produit_id', $id)->first();

        if( $veri){

            return redirect()->route('mes-publications')->with('error', 'Suppression impossible...Produit déja utilisée');

        }else{


            $verif = DB::table('ligne_commande')->where('produit_id', $id)->first();

            if($verif){

                return redirect()->route('mes-publications')->with('error', 'Suppression impossible...Produit déja utilisée');

            }else{

                DB::table('produit')->where('id', $id)->delete();

                return redirect()->route('mes-publications')->with('status', 'Produit supprimé avec succes');

            }

        }

    }


}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use DB;

class FournisseurController extends Controller
{
    //


    function VoirSuppression ($id) {

        $fou= DB::table('client')->where('id',$id)->first();
        return [
            'fou' => $fou,
        ];
    }

    function supprimer () {

        $id=request('id');


        $veri = DB::table('produit')->where('fou_id', $id)->first();

        if( $veri){

            return redirect()->route('liste_des_fournisseurs')->with('error', 'Suppression impossible...Ce fournisseur est déja associé à une ou plusieurs publications');

        }else{

            DB::table('client')->where('id', $id)->delete();

            return redirect()->route('liste_des_fournisseurs')->with('status', 'Fournisseur supprimé avec succes');

        }

    }


    function liste()
    {
        if(session('user')== null) {
            return redirect('/admin');
        }

        $fou = DB::table('client')->where('profil', 'Vendeur')->orderBydesc('id')->get();

        return view('fournisseur/liste', [

            'fou' => $fou,

            ]);
    }



    function modifier($id) {

        if(session('user')== null) {
            return redirect('/admin');
        }
        $fou1 = DB::table('client')->where('id', $id)->first();
		$fou = DB::table('client')->where('profil','Vendeur')->get();
        return view('fournisseur/modification',[

            'fou1' => $fou1,
			'fou' => $fou,

        ]);
    }


    function nouveau () {

        if(session('user')== null) {
            return redirect('/admin');
        }
		$fou = DB::table('client')->where('profil','Vendeur')->get();
        return view('fournisseur/nouveau',[
			'fou' => $fou,
		]);
    }


    function enregistrer (Request $request){
        abort(403, __('authstage16.unavailable'));
    }



    function valider (Request $request, $id){
        abort(403, __('authstage16.unavailable'));
    }






}

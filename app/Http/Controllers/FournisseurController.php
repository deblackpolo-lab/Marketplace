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

        $profile= request('profile');
        $profil= "Vendeur";
        $tel= request("tel");
        $email= request("email");
        $raison_sociale= request("raison_sociale");
		$raison_sociale = strtoupper($raison_sociale);
        $adresse= request("adresse");
        $tof=$request->file('tof');

        $name_tof = time().'.'.$tof->getClientOriginalName();

        $veri = DB::table('client')->where('profil','Vendeur')->where('nom', $raison_sociale)->first();


            if($veri){

                return redirect()->route('nouveau_fournisseur')->with('error', 'Cet enregistrement existe déjà !')
								->withInput(

              );

            }else{

				 $veri2 = DB::table('client')->where('email', $email)->first();

                     if($veri2){

						return redirect()->route('nouveau_fournisseur')->with('error', 'Cette adresse email est déjà associée à un compte !')
										->withInput(

						);

                    }else{



								DB::table('client')->insert(

								[
									'profil' => $profil,
									'nom' => $raison_sociale,
									'tel' => $tel,
									'adresse' => $adresse,
									'password' => md5(env('LEGACY_SELLER_DEFAULT_PASSWORD') ?: throw new \LogicException('Secure seller onboarding is pending; no default seller password is configured.')),
									'profile' => $profile,
									'etat' => 'Actif',
									'profile' => $profile,
									'email' => $email,
									'photo' => $tof->storeAs('Image_produit', time(). '_'.$name_tof, 'public'),
								]
							);



						return redirect()->route('nouveau_fournisseur')->with('status', 'Enregistrement effectué avec succes !');

                    }

			}


    }



    function valider (Request $request, $id){

        $profil= "Vendeur";
        $tel= request("tel");
        $email= request("email");
        $raison_sociale= request("raison_sociale");
        $raison_sociale = strtoupper($raison_sociale);
        $adresse= request("adresse");
        $tof=$request->file('tof');

        $name_tof = time().'.'.$tof->getClientOriginalName();


		DB::table('client')->where('id', $id)->update(

			[
				'profil' => $profil,
				'nom' => $raison_sociale,
				'tel' => $tel,
				'email' => $email,
				'adresse' => $adresse,
				'password' => md5(env('LEGACY_SELLER_DEFAULT_PASSWORD') ?: throw new \LogicException('Secure seller onboarding is pending; no default seller password is configured.')),
				'photo' => $tof->storeAs('Image_produit', time(). '_'.$name_tof, 'public'),
			]
		);

        return redirect()->route('liste_des_fournisseurs')->with('status', 'Modification effectuée avec succes !');

    }






}

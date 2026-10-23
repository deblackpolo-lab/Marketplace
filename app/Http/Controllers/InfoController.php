<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use DB;

class InfoController extends Controller
{
    //


    function VoirSuppression ($id) {

        $inform= DB::table('information')->where('id',$id)->first();
        return [
            'inform' => $inform,
        ];
    }

    function supprimer () {

        $id=request('id');

        DB::table('information')->where('id', $id)->delete();

         return redirect()->route('Liste_information')->with('status', 'Information supprimé avec succes');

    }


    function liste()
    {
        if(session('user')== null) {
            return redirect('/admin');
        }

        $infor = DB::table('information')->orderBydesc('id')->get();


        return view('info/liste', [

            'infor' => $infor,

            ]);
    }


    function nouveau () {

        if(session('user')== null) {
            return redirect('/admin');
        }

        return view('info/nouvel_info');
    }


    function modifier($id) {

        if(session('user')== null) {
            return redirect('/admin');
        }

        $informa = DB::table('information')->where('id', $id)->first();

        return view('info/modification',[

            'informa' => $informa,

        ]);
    }



    function enregistrer (Request $request){

        $adresse= request("adr");
        $tel1 = request("tel1");
        $tel2= request("tel2");
        $email=request("email");
        $slogan=request("slogan");
        $logo=$request->file('logo');

        $name_logo = $logo->getClientOriginalName();

        $veri = DB::table('information')->where('adresse', $adresse)
        ->where('telephone1', $tel1)
        ->where('telephone2', $tel2)
        ->where('email', $email)
        ->where('slogan', $slogan)
        ->where('nom_logo', $name_logo)
        ->first();

            if($veri){

                return redirect()->route('Nouvelle_information')->with('error', 'Information existe déjà !');

            }

            else{

                    DB::table('information')->insert(

                        [
                            'adresse' => $adresse,
                            'telephone1' => $tel1,
                            'telephone2' => $tel2,
                            'email' => $email,
                            'slogan' => $slogan,
                            'nom_logo' => $name_logo,
                            'logo' => $logo->storeAs('Image_logo', time(). '_'.$name_logo, 'public'),
                        ]
                    );

                return redirect()->route('Liste_information')->with('status', 'Information enregistrée avec succes !');

            }

    }



    function valider (Request $request, $id){

        $adresse= request("adr");
        $tel1 = request("tel1");
        $tel2= request("tel2");
        $email=request("email");
        $slogan=request("slogan");
        $logo=$request->file('logo');

        if($logo){

            $name_logo = $logo->getClientOriginalName();

            DB::table('information')->where('id', $id)->update(

                [
                    'adresse' => $adresse,
                    'telephone1' => $tel1,
                    'telephone2' => $tel2,
                    'email' => $email,
                    'slogan' => $slogan,
                    'nom_logo' => $name_logo,
                    'logo' => $logo->storeAs('Image_logo', time(). '_'.$name_logo, 'public'),
                ]
            );

        return redirect()->route('Liste_information')->with('status', 'Modification effectuée avec succes !');


        }else{

            DB::table('information')->where('id', $id)->update(

                [
                    'adresse' => $adresse,
                    'telephone1' => $tel1,
                    'telephone2' => $tel2,
                    'email' => $email,
                    'slogan' => $slogan,
                ]
            );

          return redirect()->route('Liste_information')->with('status', 'Modification effectuée avec succes !');


             }

    }






}

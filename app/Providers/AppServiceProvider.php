<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use Illuminate\Support\Facades\View;

use Illuminate\Support\Facades\Schema;

use DB;

use Illuminate\Support\Facades\App;

use Illuminate\Support\Facades\URL;


class AppServiceProvider extends ServiceProvider
{


    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //

        require_once app_path('Helpers/ProductHelper.php');

        if (app()->environment('production')) {
        URL::forceScheme('https');
    }

         if (env('APP_ENV') === 'production') {
             URL::forceScheme('https');
          }


        App::setLocale(session('locale', config('app.locale')));

        $sharedInformation = null;

        // Load storefront data only when rendering, not during console/bootstrap.
        View::composer('*', function ($view) use (&$sharedInformation) {
            // Authentication/onboarding forms share a static layout without storefront queries.
            if (str_starts_with($view->name(), 'auth.stage16.')
                || str_starts_with($view->name(), 'seller.stage18.')
                || str_starts_with($view->name(), 'seller.stage19.')) {
                return;
            }

            if ($sharedInformation === null) {
                $info = $lastInfo = null;

                // An uninitialized schema is allowed; connection/query errors propagate.
                if (Schema::hasTable('information')) {
                    $info = DB::table('information')->first();
                    $lastInfo = DB::table('information')->latest('id')->first();
                }

                $sharedInformation = [
                    'info_logo' => $lastInfo ? $lastInfo->logo : '',
                    'tel1' => $lastInfo ? $lastInfo->telephone1 : '',
                    'tel2' => $lastInfo ? $lastInfo->telephone2 : '',
                    'email' => $lastInfo ? $lastInfo->email : '',
                    'adresse' => $lastInfo ? $lastInfo->adresse : '',
                    'info' => $info,
                ];
            }

            // Keep explicitly supplied controller view data ahead of shared defaults.
            View::share(array_merge($sharedInformation, ['rech' => request('rech')]));
        });



    }




}

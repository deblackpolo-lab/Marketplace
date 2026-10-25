<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | Samass Market</title>
    <link rel="icon" href="{{ asset('assets/images/aa.ico') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/helper.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <style>
        .stage16-auth-header { background: #435aa7; color: #fff; padding: 20px 0; }
        .stage16-auth-header a { color: #fff; }
        .stage16-auth-header nav { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; }
        .stage16-auth-brand { font-size: 22px; font-weight: 700; }
        .stage16-auth-main { padding-top: 40px; }
        .stage16-auth-main .register-button { background: #435aa7; width: 100%; float: none; }
        .stage16-auth-main .register-button:hover { background: #354886; }
        .stage16-auth-main a { text-decoration: underline; }
        .stage16-auth-main input { max-width: 100%; }
        .stage16-auth-main input:focus, .stage16-auth-main button:focus,
        .stage16-auth-main a:focus, .stage16-auth-header a:focus { outline: 3px solid #b98d12; outline-offset: 3px; }
        .stage16-auth-main .alert ul { margin-bottom: 0; padding-left: 20px; }
        .stage16-auth-links { display: flex; flex-wrap: wrap; gap: 16px; margin-top: 24px; }
        @media (max-width: 575px) { .stage16-auth-main { padding-top: 24px; } }
    </style>
</head>
<body>
    <header class="stage16-auth-header">
        <div class="container">
            <nav aria-label="{{ __('authstage16.navigation') }}">
                <a class="stage16-auth-brand" href="{{ route('accueil') }}">Samass Market</a>
                <a href="{{ route('accueil') }}">{{ __('authstage16.back_storefront') }}</a>
                @hasSection('hide-locale')
                @else
                    @foreach (LaravelLocalization::getSupportedLocales() as $localeCode => $properties)
                        <a rel="alternate" hreflang="{{ $localeCode }}"
                           lang="{{ $localeCode }}"
                           @if ($localeCode === app()->getLocale()) aria-current="page" @endif
                           href="{{ LaravelLocalization::getLocalizedURL($localeCode, url()->current(), [], true) }}">{{ $properties['native'] }}</a>
                    @endforeach
                @endif
            </nav>
        </div>
    </header>
    <main class="page-content mb-50 stage16-auth-main" id="main-content">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6 col-md-8 col-12">
                    <div class="login-form">
                        <h1 class="login-title h4">@yield('title')</h1>
                        @if (session('status'))
                            <div class="alert alert-success" role="status">{{ __(session('status')) }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger" role="alert">{{ __(session('error')) }}</div>
                        @endif
                        @if ($errors->any())
                            <div class="alert alert-danger" role="alert">
                                <p>{{ __('authstage16.check_fields') }}</p>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @yield('content')
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>

<!DOCTYPE html>
<html class="no-js" lang="zxx">


<!-- Mirrored from htmldemo.hasthemes.com/greenfarm/greenfarm/index.html by HTTrack Website Copier/3.x [XR&CO'2014], Sat, 10 Jul 2021 07:56:25 GMT -->
<!-- Added by HTTrack --><meta http-equiv="content-type" content="text/html;charset=UTF-8" /><!-- /Added by HTTrack -->
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<title>Administration | E-Commerce</title>
	<meta name="description" content="">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<!-- Favicon -->
	<link rel="icon" href="{{asset('assets/images/aa.ico')}}">

	<!-- CSS
	============================================ -->
	<!-- Bootstrap CSS -->
	<link href="{{asset('assets/css/bootstrap.min.css')}}" rel="stylesheet">

	<!-- FontAwesome CSS -->
	<link href="{{asset('assets/css/font-awesome.min.css')}}" rel="stylesheet">

	<!-- Elegent CSS -->
	<link href="{{asset('assets/css/elegent.min.css')}}" rel="stylesheet">

	<!-- Plugins CSS -->
	<link href="{{asset('assets/css/plugins.css')}}" rel="stylesheet">

	<!-- Helper CSS -->
	<link href="{{asset('assets/css/helper.css')}}" rel="stylesheet">

	<!-- Main CSS -->
	<link href="{{asset('assets/css/main.css')}}" rel="stylesheet">

	<!-- Modernizer JS -->
	<script src="{{asset('assets/js/vendor/modernizr-2.8.3.min.js')}}"></script>


	<style>

	   .breadcrumb-area .breadcrumb-container {
			border-bottom: 1px solid #dddddd;
			padding: 0px 0;

	    }

	    .header-bottom {
			background-color: #435aa7 !important;

		}


			 .register-button {
				background-color: #435aa7;
			}

			.register-button:hover {
				background-color: #9f8024;
			}

			footer {
				background-color: #435aa7;
			}

			body {

				color: var(--dark);

			}

			.copyright-section .copyright-segment p a {
				color: var(--white);
			}

			.copyright-section .copyright-segment p span.separator {

				color: var(--white);
			}

	</style>

</head>

<body style="padding-top: 125px">

	<!--=============================================
	=            Header         =
	=============================================-->

		<header>
		<!--=======  header top  =======-->



		<!--=======  End of header top  =======-->

		<!--=======  header bottom  =======-->

		<div class="header-bottom header-bottom-other header-sticky">
			<div class="container" >
				<div class="row">
					<div class="col-md-6 col-sm-12 col-xs-12 text-lg-left text-md-center text-sm-center">

						<!-- logo -->
						<div class="logo mt-15 mb-10">

						   <a href="{{route('accueil')}}">
							 <img src="{{asset('storage/'.$info_logo)}}" alt="logo" style="height: 70px ; border-radius:30px !important" alt="">
							</a>

							<a href="">
								<h4 style="text-align: center; color:white !important"><strong>ADMINISTRATION </strong></h4>
							</a>
						</div>
						<!-- end of logo -->
					</div>
					<div class="col-md-6 col-sm-12 col-xs-12">
						<div
							class="menubar-top d-flex justify-content-between align-items-center flex-sm-wrap flex-md-wrap flex-lg-nowrap mt-sm-15">
							<!-- header phone number -->
							<div class="header-contact d-flex">


							</div>
							<!-- end of header phone number -->
							<!-- search bar -->

							<!-- end of search bar -->
							<!-- shopping cart -->

						</div>

						<!--=============================================
							=            navigation menu         =
							=============================================-->

						<!-- navigation section -->
						<div class="main-menu main-menu-other-homepage">
							<nav>
								<ul>

								</ul>
							</nav>
						</div>
						<!-- end of navigation section -->

						<!--=====  End of navigation menu  ======-->


					</div>
					<div class="col-12">
						<!-- Mobile Menu -->
						<div class="mobile-menu d-block d-lg-none"></div>
					</div>
				</div>
			</div>

			<!--=============================================
			=            navigation menu         =
			=============================================-->

			<div class="home-other-navigation-menu">
				<div class="container">
					<div class="row">
						<div class="col-lg-12">
							<!-- navigation section -->
							<div class="main-menu">
								<nav>
									<ul>


									</ul>
								</nav>
							</div>
							<!-- end of navigation section -->
						</div>
					</div>
				</div>
			</div>

			<!--=====  End of navigation menu  ======-->


		</div>

		<!--=======  End of header bottom  =======-->


	</header>

	<!--=====  End of Header  ======-->

	<!--=============================================
	=            Hero slider Area         =
	=============================================-->
    <div class="page-content mb-50">
		<div class="container">
			<div class="row">

				 <div class="col-lg-4 offset-lg-4 col-md-12 ">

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
					<form action="{{route('loginPost')}}" method="post">
                        {{csrf_field()}}
						<div class="login-form">
							<h4 class="login-title" style="text-align:center">

							<img src="{{asset('storage/'.$info_logo)}}" alt="logo" style="height: 50px" alt="">

							</h4>

							<div class="row">
								<div class="col-md-12 col-12 mb-20">
									<label>Login*</label>
									<input class="mb-0" type="text" name="login" placeholder="Entrer votre login" required>
								</div>
								<div class="col-12 mb-20">
									<label>Mot de passe</label>
									<input class="mb-0" type="password" name="password" placeholder="Entrer votre mot de passe" required>
								</div>
								<div class="col-md-3">


								</div>

								<div class="col-md-6 mt-10 mb-20 text-left text-md-right">
									<a href="{{route('forgot_password')}}"> <u>Mot de passe oublié ?</u></a>
								</div>

								<div class="col-md-12">
									<button type="submit" class="register-button mt-0" style="text-align:center;width:100%">Connexion</button>
								</div>

							</div>
						</div>

					</form>
				</div>

			</div>
		</div>
	</div>

	<!--=====  End of Brand logo slider  ======-->



	<!--=============================================
	=            Footer         =
	=============================================-->

	<footer>
		<!--=======  newsletter section  =======-->


		<!--=======  End of newsletter section  =======-->

		<!--=======  social contact section  =======-->

		<div class="social-contact-section pt-50 pb-50">
			<div class="container">
				<div class="row">
					<div class="col-lg-4 col-md-12 order-2 order-md-2 order-sm-2 order-lg-1">
						<!--=======  social media links  =======-->

						<div class="social-media-section">
							<h3 style="color:#fff">{{ __('messages.sv') }} </h3>
							<div class="social-links">
								<a class="facebook" href="http://www.facebook.com/" data-tooltip="Facebook"><i
										class="fa fa-facebook"></i></a>
								<a class="twitter" href="http://www.twitter.com/" data-tooltip="Twitter"><i
										class="fa fa-twitter"></i></a>
								<a class="instagram" href="http://www.instagram.com/" data-tooltip="Instagram"><i
										class="fa fa-instagram"></i></a>
								<a class="linkedin" href="http://www.linkedin.com/" data-tooltip="Linkedin"><i
										class="fa fa-linkedin"></i></a>
							</div>
						</div>

						<!--=======  End of social media links  =======-->

					</div>
					<div class="col-lg-8 col-md-12 order-1 order-md-1 order-sm-1 order-lg-2  mb-sm-50 mb-xs-50">
						<!--=======  contact summery  =======-->

						<div class="contact-summery">
							<h3 style="color:#fff">{{ __('messages.coninf') }}</h3>

							<!--=======  contact segments  =======-->

							<div class="contact-segments d-flex justify-content-between flex-wrap flex-lg-nowrap">
								<!--=======  single contact  =======-->

								<div class="single-contact d-flex mb-xs-20">
									<div class="icon">
										<span class="icon_pin_alt"></span>
									</div>
									<div class="contact-info">
										<p>{{ __('messages.adr') }}: <span>{{$adresse}}</span></p>
									</div>
								</div>

								<!--=======  End of single contact  =======-->
								<!--=======  single contact  =======-->

								<div class="single-contact d-flex mb-xs-20">
									<div class="icon">
										<span class="icon_mobile"></span>
									</div>
									<div class="contact-info">
										<p>{{ __('messages.tel') }}: <span>{{$tel1}}</span></p>
									</div>
								</div>

								<!--=======  End of single contact  =======-->
								<!--=======  single contact  =======-->

								<div class="single-contact d-flex">
									<div class="icon">
										<span class="icon_mail_alt"></span>
									</div>
									<div class="contact-info">
										<p>{{ __('messages.em') }}: <span>{{$email}}</span></p>
									</div>
								</div>

								<!--=======  End of single contact  =======-->
							</div>

							<!--=======  End of contact segments  =======-->



						</div>

						<!--=======  End of contact summery  =======-->

					</div>
				</div>
			</div>
		</div>

		<!--=======  End of social contact section  =======-->

		<!--=======  footer navigation  =======-->


		<!--=======  End of footer navigation  =======-->


		<!--=======  copyright section  =======-->

		<div class="copyright-section pb-35">
			<div class="container">
				<div class="row align-items-md-center align-items-sm-center">
					<div class="col-lg-4 col-md-6 col-sm-12 col-xs-12 text-center text-md-left">
						<!--=======  copyright text	  =======-->

						<div class="copyright-segment">
							<p>
								<a href="#" style="color:#fff">{{ __('messages.poli') }}</a>
								<span class="separator" style="color:#fff">|</span>
								<a href="#" style="color:#fff">{{ __('messages.tercon') }}</a>
							</p>
						</div>

						<!--=======  End of copyright text	  =======-->

					</div>

					<div class="col-lg-3 col-md-6 col-sm-12 col-xs-12 text-center text-md-left">
						<!--=======  copyright text	  =======-->

					 <div class="header-advance-search">
								<form action="{{route('searchPost')}}" method="POST">
								{{csrf_field()}}
									<input type="text" placeholder="{{ __('messages.rech') }}" value="{{$rech}}" name="rech">
									<button type="submit"><span class="icon_search"></span></button>
								</form>
							</div>
						<!--=======  End of copyright text	  =======-->

					</div>
					<div class="col-lg-5 col-md-6 col-sm-12 col-xs-12">
						<!--=======  payment info  =======-->

						<div class="payment-info text-center text-md-right">
							<p style="color: white" class="copyright-text">&copy; 2023 <a href="https://htmldemo.hasthemes.com/">ZEK CORP</a>. {{ __('messages.todr') }}</p>
						</div>

						<!--=======  End of payment info  =======-->

					</div>
				</div>
			</div>
		</div>

		<!--=======  End of copyright section  =======-->
	</footer>




	<!-- scroll to top  -->
	<a href="#" class="scroll-top"></a>
	<!-- end of scroll to top -->

	<!-- JS
	============================================ -->
	<!-- jQuery JS -->
	<script src="{{asset('assets/js/vendor/jquery.min.js')}}"></script>

	<!-- Popper JS -->
	<script src="{{asset('assets/js/popper.min.js')}}"></script>

	<!-- Bootstrap JS -->
	<script src="{{asset('assets/js/bootstrap.min.js')}}"></script>

	<!-- Plugins JS -->
	<script src="{{asset('assets/js/plugins.js')}}"></script>

	<!-- Main JS -->
	<script src="{{asset('assets/js/main.js')}}"></script>

	 @stack('scripts')

</body>


<!-- Mirrored from htmldemo.hasthemes.com/greenfarm/greenfarm/index.html by HTTrack Website Copier/3.x [XR&CO'2014], Sat, 10 Jul 2021 08:03:03 GMT -->
</html>
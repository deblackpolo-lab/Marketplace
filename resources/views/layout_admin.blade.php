<!DOCTYPE html>
<html class="no-js" lang="zxx">


<!-- Mirrored from htmldemo.hasthemes.com/greenfarm/greenfarm/index.html by HTTrack Website Copier/3.x [XR&CO'2014], Sat, 10 Jul 2021 07:56:25 GMT -->
<!-- Added by HTTrack --><meta http-equiv="content-type" content="text/html;charset=UTF-8" /><!-- /Added by HTTrack -->
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<title>@yield('title') | Samass Market</title>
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

	<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">

<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">

	<!-- Modernizer JS -->
	<script src="{{asset('assets/js/vendor/modernizr-2.8.3.min.js')}}"></script>

	<style>

		.home-other-navigation-menu {
			background-color: #435aa7 !important;

		}

		footer {
			background-color: #435aa7 !important;
		}

		.myaccount-tab-menu a:hover, .myaccount-tab-menu a.active {
				background-color: #435aa7 !important;
				color: #ffffff !important;
		}

		.register-button:hover {
			background-color: #435aa7 !important;
		}

		.register-button {

			background-color:  #435aa7 !important;
		}

		.btn-success {
			color: #fff;
			background-color: #435aa7 !important;
			border-color: #435aa7 !important;
		}

		h1, h2, h3, h4, h5, h6 {
			color: indigo !important;
			font-family: fangsong !important;
			text-transform: uppercase;
		}

		.myaccount-tab-menu a {
			color: #317ac3 !important;
			font-weight: 600 !important;
			font-size: 15px !important;
			text-transform: capitalize !important;
		}

		 .myaccount-tab-menu a.active {
            color: white !important; /* Le texte devient blanc */

         }

		 .page-item.active .page-link {
				z-index: 3;
				color: #fff;
				background-color:#435aa7 !important;
				border-color: #435aa7 !important;
			}





	</style>

    <style>
		.switch {
		  position: relative;
		  display: inline-block;
		  width: 50px;
		  height: 28px;
		}

		.switch input {
		  opacity: 0;
		  width: 0;
		  height: 0;
		}

		.slider {
		  position: absolute;
		  cursor: pointer;
		  background-color: #ccc;
		  transition: .4s;
		  border-radius: 34px;
		  top: 0;
		  left: 0;
		  right: 0;
		  bottom: 0;
		}

		.slider::before {
		  position: absolute;
		  content: "";
		  height: 20px;
		  width: 20px;
		  left: 4px;
		  bottom: 4px;
		  background-color: white;
		  transition: .4s;
		  border-radius: 50%;
		}

		input:checked + .slider {
		  background-color: #2196F3;
		}

		input:checked + .slider::before {
		  transform: translateX(22px);
		}

	</style>




</head>

<body style="padding-top: 100px">

	<!--=============================================
	=            Header         =
	=============================================-->

		<header>
		<!--=======  header top  =======-->

		<!--=======  End of header top  =======-->

		<!--=======  header bottom  =======-->

		<div class="header-bottom header-bottom-other header-sticky">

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
									   <li>

									     <a href="{{route('accueil')}}">
											 <img  src="{{asset('storage/'.$info_logo)}}" alt="logo" style="margin:5px; height: 50px ; border-radius:30px !important" alt="">
											</a>
									   </li>
									   <li><a class="active" href="{{route('Accueil_admin')}}"><strong> ADMINISTRATION </strong></a></li>
									   <li style="margin-left:300px;"><a class="active" href="{{route('accueil')}}"><strong> <i class="fa fa-eye fa-1x"></i> VISIUALISER LE SITE WEB</strong></a></li>
									   <li style="margin-left:300px;"><a class="active" href="#"><strong> <i class="fa fa-user fa-1x"></i> Hello! {{session('user')->nom_user}} {{session('user')->prenom}}</strong></a></li>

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

	@yield('content')

	<!--=====  End of Brand logo slider  ======-->



	<!--=============================================
	=            Footer         =
	=============================================-->

	<footer>
		<!--=======  newsletter section  =======-->

	<hr>

		<div class="copyright-section pt-35 pb-35">
			<div class="container">
				<div class="row align-items-md-center align-items-sm-center">
					<div class="col-lg-4 col-md-6 col-sm-12 col-xs-12 text-center text-md-left">
						<!--=======  copyright text	  =======-->

						<div class="copyright-segment">
							<p >
								<a style="color:white" href="#">Powered By ZEK Corporation</a>
								<span style="color:white"  class="separator">|</span>
								<a style="color:white" href="#">Termes et conditions</a>
							</p>

						</div>

						<!--=======  End of copyright text	  =======-->

					</div>
					<div class="col-lg-8 col-md-6 col-sm-12 col-xs-12">
						<!--=======  payment info  =======-->

						<div class="payment-info text-center text-md-right">
							<p style="color:white" class="copyright-text">&copy; 2023 <a style="color:white" href="#">ZEK CORP</a>. TOUS DROITS RESERVÉS.</p>
						</div>

						<!--=======  End of payment info  =======-->

					</div>
				</div>
			</div>
		</div>

		<!--=======  End of copyright section  =======-->
	</footer>

	<!--=====  End of Footer  ======-->

	<!--=============================================
	=            Quick view modal         =
	=============================================-->


	<!--=====  End of Quick view modal  ======-->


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

	<script src="{{asset('assets/js/select2.js')}}"></script>

	<!-- Main JS -->
	<script src="{{asset('assets/js/main.js')}}"></script>

	<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>

<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>

<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>

<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.min.js"></script>

	 <script>

		  $(function () {
					$('[data-toggle="tooltip"]').tooltip()
		  })

  </script>

	 @stack('scripts')

</body>


<!-- Mirrored from htmldemo.hasthemes.com/greenfarm/greenfarm/index.html by HTTrack Website Copier/3.x [XR&CO'2014], Sat, 10 Jul 2021 08:03:03 GMT -->
</html>
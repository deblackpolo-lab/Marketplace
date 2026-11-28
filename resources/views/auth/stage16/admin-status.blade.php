@php
    $adminViews=['dashboard','overview','sellers','customers','products','orders','reviews','reports','categories','promotions','banners','content','transactions','payouts','commissions','invoices','settings','roles','audit','backup'];
    $requestedAdminView=request()->query('view','dashboard');
    $adminPage=is_string($requestedAdminView)&&in_array($requestedAdminView,$adminViews,true)?$requestedAdminView:'dashboard';
@endphp
@extends($adminPage==='dashboard'?'auth.stage16.admin.dashboard':'auth.stage16.admin.management')

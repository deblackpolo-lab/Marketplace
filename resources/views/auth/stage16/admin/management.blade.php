@extends('auth.stage16.admin.layout')
@section('dashboard-title',__('adminpages.page_'.$adminPage))
@section('dashboard-intro',__('adminpages.intro_'.$adminPage))
@section('dashboard-content')
@include('auth.stage16.admin.reference.page')
@endsection

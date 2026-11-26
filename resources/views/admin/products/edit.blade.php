@extends('layouts.admin')
@section('title', 'Sửa sản phẩm - PetStation')
@section('header_title', 'Sửa sản phẩm')
@section('content')
<form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">@csrf @method('PUT') @include('admin.products._form')</form>
@endsection

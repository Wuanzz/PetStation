@extends('layouts.admin')
@section('title', 'Thêm sản phẩm - PetStation')
@section('header_title', 'Thêm sản phẩm')
@section('content')
<form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" x-data="{ submitting: false }" x-on:submit="submitting = true">@csrf @include('admin.products._form')</form>
@endsection

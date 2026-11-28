@extends('layouts.admin')
@section('title','Thêm gói Spa - PetStation')
@section('header_title','Thêm gói Spa')
@section('content')<form method="POST" action="{{ route('admin.spa-services.store') }}" enctype="multipart/form-data" x-data="{ submitting: false }" x-on:submit="submitting = true">@csrf @include('admin.spa-services._form')</form>@endsection

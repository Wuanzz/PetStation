@extends('layouts.admin')
@section('title','Sửa gói Spa - PetStation')
@section('header_title','Chỉnh sửa gói Spa')
@section('content')<form method="POST" action="{{ route('admin.spa-services.update',$spaService) }}" enctype="multipart/form-data" x-data="{ submitting: false }" x-on:submit="submitting = true">@csrf @method('PUT') @include('admin.spa-services._form')</form>@endsection

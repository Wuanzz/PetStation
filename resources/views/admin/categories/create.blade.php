@extends('layouts.admin')
@section('title', 'Thêm danh mục - PetStation')
@section('header_title', 'Thêm danh mục')
@section('content')
<form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" x-data="{ submitting: false }" x-on:submit="submitting = true">@csrf @include('admin.categories._form')</form>
@endsection

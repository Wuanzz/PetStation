@extends('layouts.admin')
@section('title', 'Sửa danh mục - PetStation')
@section('header_title', 'Sửa danh mục')
@section('content')
<form method="POST" action="{{ route('admin.categories.update', $category) }}" enctype="multipart/form-data" x-data="{ submitting: false }" x-on:submit="submitting = true">@csrf @method('PUT') @include('admin.categories._form')</form>
@endsection

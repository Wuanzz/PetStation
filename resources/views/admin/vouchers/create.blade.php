@extends('layouts.admin')
@section('title','Thêm mã giảm giá - PetStation')
@section('header_title','Thêm mã giảm giá')
@section('content')<form method="POST" action="{{ route('admin.vouchers.store') }}" x-data="{ submitting: false }" x-on:submit="submitting = true">@csrf @include('admin.vouchers._form')</form>@endsection

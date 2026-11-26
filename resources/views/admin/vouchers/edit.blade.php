@extends('layouts.admin')
@section('title','Sửa mã giảm giá - PetStation')
@section('header_title','Chỉnh sửa mã ' . $voucher->code)
@section('content')<form method="POST" action="{{ route('admin.vouchers.update',$voucher) }}">@csrf @method('PUT') @include('admin.vouchers._form')</form>@endsection

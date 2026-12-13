@extends('layouts.app')

@section('title', $supplier->supplier_name . ' — Supplier Profile')

@section('content')
    @include('partials.supplier_profile', ['role' => 'staff'])
@endsection

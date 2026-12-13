@extends('layouts.app')

@section('title', 'Weekly Physical Inventory Reviews')

@section('content')
    @include('partials.inventory_reviews', ['role' => 'staff'])
@endsection

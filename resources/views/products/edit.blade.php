@extends('layouts.app')

@section('title', 'Modifier le produit')
@section('subtitle', $product->name)

@section('content')
    <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('products._form', ['product' => $product])
    </form>
@endsection

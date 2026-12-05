@extends('layouts.app')

@section('title', 'Nouveau produit')
@section('subtitle', 'Ajouter un article au catalogue')

@section('content')
    <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data">
        @csrf
        @include('products._form')
    </form>
@endsection

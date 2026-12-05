@extends('layouts.app')

@section('title', 'Modifier la catégorie')
@section('subtitle', $category->name)

@section('content')
    <form method="POST" action="{{ route('categories.update', $category) }}">
        @csrf @method('PUT')
        @include('categories._form', ['category' => $category])
    </form>
@endsection

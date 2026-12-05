@extends('layouts.app')

@section('title', 'Nouvelle catégorie')
@section('subtitle', 'Organiser le catalogue')

@section('content')
    <form method="POST" action="{{ route('categories.store') }}">
        @csrf
        @include('categories._form')
    </form>
@endsection

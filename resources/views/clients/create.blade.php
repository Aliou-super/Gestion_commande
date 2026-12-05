@extends('layouts.app')

@section('title', 'Nouveau client')
@section('subtitle', 'Créer une fiche client')

@section('content')
    <form method="POST" action="{{ route('clients.store') }}" enctype="multipart/form-data">
        @csrf
        @include('clients._form')
    </form>
@endsection

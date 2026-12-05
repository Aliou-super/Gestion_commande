@extends('layouts.app')

@section('title', 'Modifier le client')
@section('subtitle', $client->full_name)

@section('content')
    <form method="POST" action="{{ route('clients.update', $client) }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        @include('clients._form', ['client' => $client])
    </form>
@endsection

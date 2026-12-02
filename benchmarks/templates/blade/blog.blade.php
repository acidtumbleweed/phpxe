@extends('layout')
@section('content')
<h1>{{ $title }}</h1>
@foreach ($posts as $post)@include('card', ['post' => $post])@endforeach
@endsection

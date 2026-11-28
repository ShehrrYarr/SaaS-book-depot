@extends('errors.layout')

@section('code', '404')
@section('icon', 'ri-compass-3-line')
@section('title', 'Page not found')
@section('message', 'The link may be old or mistyped, or the item may have been removed.')
@section('action')
    <a href="{{ route('find-shop') }}" class="btn btn-primary">Find your shop</a>
@endsection

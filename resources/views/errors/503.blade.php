@extends('errors.layout')

@section('code', '503')
@section('icon', 'ri-tools-line')
@section('title', 'Back in a few minutes')
@section('message')
    {{ config('app.name') }} is being updated. Your data is safe; reload this page in a few minutes.
@endsection
@section('action')
    <button type="button" class="btn btn-primary" onclick="location.reload()">Reload</button>
@endsection

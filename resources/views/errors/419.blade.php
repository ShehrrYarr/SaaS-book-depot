@extends('errors.layout')

@section('code', '419')
@section('icon', 'ri-time-line')
@section('title', 'This page has expired')
@section('message', 'It was open for a long time, or you signed in or out in another tab. Reload the page and try again; nothing was saved.')
@section('action')
    <button type="button" class="btn btn-primary" onclick="location.reload()">Reload</button>
@endsection

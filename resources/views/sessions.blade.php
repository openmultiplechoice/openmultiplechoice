@extends('layouts.app')

@section('title', 'Sessions')

@section('content')

<div id="appconfig" data-university-year-end="{{ config('app.university_year_end') }}"></div>

<div id="NewSessionView"></div>
@vite(['resources/js/NewSessionView.js'])

@endsection

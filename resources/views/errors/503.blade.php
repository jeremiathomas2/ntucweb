@extends('layouts.app')

@section('title', 'Temporarily unavailable – TUCASA NTUC')

@section('content')
<x-error-page
    code="503"
    title="Temporarily unavailable"
    icon="fi-rr-cloud"
    image="resources/images/503.png"
    message="The site is temporarily unavailable, usually for maintenance. Please check back soon." />
@endsection

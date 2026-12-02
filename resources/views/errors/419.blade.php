@extends('layouts.app')

@section('title', 'Page expired – TUCASA NTUC')

@section('content')
<x-error-page
    code="419"
    title="Page expired"
    icon="fi-rr-clock"
    image="resources/images/419.png"
    message="Your session has expired for security reasons. Please go back and try again." />
@endsection

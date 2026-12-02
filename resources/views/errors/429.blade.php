@extends('layouts.app')

@section('title', 'Too many requests – TUCASA NTUC')

@section('content')
<x-error-page
    code="429"
    title="Too many requests"
    icon="fi-rr-hourglass"
    image="resources/images/429.png"
    message="You've made too many requests in a short time. Please wait a moment and try again." />
@endsection

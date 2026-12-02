@extends('layouts.app')

@section('title', 'Something went wrong – TUCASA NTUC')

@section('content')
<x-error-page
    code="500"
    title="Something went wrong"
    icon="fi-rr-engine-warning"
    image="resources/images/500.png"
    message="Something went wrong on our end. Our team has been notified — please try again shortly." />
@endsection

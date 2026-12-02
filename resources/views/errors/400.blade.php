@extends('layouts.app')

@section('title', 'Bad request – TUCASA NTUC')

@section('content')
<x-error-page
    code="400"
    title="Bad request"
    icon="fi-rr-triangle-warning"
    image="resources/images/error.png"
    message="Something about the request wasn't quite right. Please go back and try again." />
@endsection

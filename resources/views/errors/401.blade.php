@extends('layouts.app')

@section('title', 'Sign in required – TUCASA NTUC')

@section('content')
<x-error-page
    code="401"
    title="Sign in required"
    icon="fi-rr-lock"
    image="resources/images/401.png"
    message="You need to sign in to view this page." />
@endsection

@extends('layouts.app')

@section('title', 'Access denied – TUCASA NTUC')

@section('content')
<x-error-page
    code="403"
    title="Access denied"
    icon="fi-rr-ban"
    image="resources/images/403.png"
    message="You don't have permission to view this page." />
@endsection

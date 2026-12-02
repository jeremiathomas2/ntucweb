@extends('layouts.app')

@section('title', 'Page not found – TUCASA NTUC')

@section('content')
<x-error-page
    code="404"
    title="Page not found"
    icon="fi-rr-search"
    image="resources/images/404.png"
    message="We couldn't find the page you were looking for. It may have been moved, renamed, or no longer exists." />
@endsection

@extends('layouts.page')

@section('title', __('pages.home.title'))

@section('content')
    <p>{{ __('pages.home.intro') }}</p>
    <p>{{ __('pages.home.address') }}</p>
    <p><code>{{ url('/mcp') }}</code></p>
@endsection

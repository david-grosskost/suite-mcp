@extends('layouts.page')

@section('title', __('pages.home.title'))

@section('content')
    @if (session('disconnected'))
        <p class="notice" role="status">{{ __('pages.home.disconnected') }}</p>
    @endif

    <p>{{ __('pages.home.intro') }}</p>
    <p>{{ __('pages.home.address') }}</p>
    <p><code>{{ url('/mcp') }}</code></p>

    @auth('web')
        <p>{{ __('pages.home.signed_in', ['name' => auth('web')->user()->name]) }}</p>
        <form method="post" action="{{ route('disconnect') }}" class="actions">
            @csrf
            <button type="submit" class="button">{{ __('pages.home.disconnect') }}</button>
        </form>
        <p class="muted">{{ __('pages.home.disconnect_help') }}</p>
    @else
        <p class="muted">{{ __('pages.home.signed_out') }}</p>
        <p class="actions"><a class="button" href="{{ route('login') }}">{{ __('pages.home.sign_in') }}</a></p>
    @endauth
@endsection

@extends('layouts.page')

@section('title', __("pages.sign_in_failed.{$reason}.title"))

@section('content')
    <p>{{ __("pages.sign_in_failed.{$reason}.text") }}</p>
    <p class="actions">
        <a class="button button-primary" href="{{ route('login') }}">{{ __('pages.sign_in_failed.retry') }}</a>
        <a class="button" href="{{ config('suitecrm.url') }}" target="_blank" rel="noopener">{{ __('pages.sign_in_failed.open_suitecrm') }}</a>
    </p>
@endsection

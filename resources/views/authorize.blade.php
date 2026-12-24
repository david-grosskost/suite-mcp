@extends('layouts.page')

@section('title', __('pages.authorize.title', ['client' => $client->name]))

@section('content')
    <p>{{ __('pages.authorize.intro', ['client' => $client->name, 'name' => $user->name]) }}</p>
    <ul>
        <li>{{ __('pages.authorize.read') }}</li>
        <li>{{ __(config('suitecrm.writes_enabled') ? 'pages.authorize.write' : 'pages.authorize.no_write') }}</li>
        <li>{{ __('pages.authorize.rights') }}</li>
    </ul>
    <p class="muted">{{ __('pages.authorize.destination', ['host' => parse_url((string) $request->query('redirect_uri', $client->redirect_uris[0] ?? ''), PHP_URL_HOST)]) }}</p>

    <div class="actions">
        <form method="post" action="{{ route('passport.authorizations.approve') }}">
            @csrf
            <input type="hidden" name="state" value="{{ $request->query('state') }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit" class="button button-primary">{{ __('pages.authorize.approve') }}</button>
        </form>
        <form method="post" action="{{ route('passport.authorizations.deny') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="state" value="{{ $request->query('state') }}">
            <input type="hidden" name="client_id" value="{{ $client->getKey() }}">
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button type="submit" class="button">{{ __('pages.authorize.deny') }}</button>
        </form>
    </div>
@endsection

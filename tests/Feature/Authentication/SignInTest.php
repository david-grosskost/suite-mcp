<?php

use App\Http\Integrations\SuiteCrm\Requests\CurrentUserRequest;
use App\Http\Integrations\SuiteCrm\Requests\TokenRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Saloon\Http\Faking\MockResponse;

/**
 * Starts a sign-in and returns the parameters sent to SuiteCRM.
 */
function startSignIn(): array
{
    $location = test()->get('/login')->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $parameters);

    return ['url' => strtok($location, '?'), ...$parameters];
}

it('sends the person to SuiteCRM with a state and PKCE', function (): void {
    $sent = startSignIn();

    expect($sent)->toMatchArray([
        'url' => 'https://crm.test/legacy/index.php',
        'module' => 'OAuth2AuthCodes',
        'action' => 'authorize',
        'response_type' => 'code',
        'client_id' => 'test-client',
        'redirect_uri' => 'https://suite-mcp.test/suitecrm/callback',
        'code_challenge_method' => 'S256',
    ])->and($sent['state'])->toHaveLength(40)
        ->and($sent['code_challenge'])->toHaveLength(43)
        ->and($sent)->not->toHaveKey('client_secret');
});

it('signs the person in and keeps their tokens encrypted', function (): void {
    $crm = fakeSuiteCrm([TokenRequest::class => tokenResponse()]);
    $sent = startSignIn();

    $this->get('/suitecrm/callback?'.http_build_query(['state' => $sent['state'], 'code' => 'the-code']))->assertRedirect('/');

    $user = User::query()->sole();
    $crm->assertSent(function ($request, $response) use ($sent): bool {
        if (! $request instanceof TokenRequest) {
            return false;
        }
        $body = $response->getPendingRequest()->body()->all();
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $body['code_verifier'], true)), '+/', '-_'), '=');

        return $body['code'] === 'the-code' && $challenge === $sent['code_challenge'] && $body['client_secret'] === 'test-client-secret';
    });
    $this->assertAuthenticatedAs($user, 'web');
    expect($user->only('suitecrm_user_id', 'user_name', 'name', 'suitecrm_access_token'))->toBe([
        'suitecrm_user_id' => 'crm-user-1', 'user_name' => 'camille', 'name' => 'Camille Martin', 'suitecrm_access_token' => 'access-new',
    ])->and(implode(' ', (array) DB::table('users')->first()))->not->toContain('access-new')->not->toContain('refresh-new')
        ->and($user->toJson())->not->toContain('access-new');
});

it('goes back to the page asked for before the sign-in', function (): void {
    fakeSuiteCrm([TokenRequest::class => tokenResponse()]);
    $this->withSession(['url.intended' => 'https://suite-mcp.test/oauth/authorize?client_id=1']);
    $sent = startSignIn();

    $this->get('/suitecrm/callback?'.http_build_query(['state' => $sent['state'], 'code' => 'the-code']))
        ->assertRedirect('https://suite-mcp.test/oauth/authorize?client_id=1');
});

it('refuses a wrong, missing or replayed state', function (): void {
    $crm = fakeSuiteCrm([TokenRequest::class => tokenResponse()]);

    $this->get('/suitecrm/callback?state=x&code=the-code')->assertStatus(400)->assertSee('Réessayer');

    startSignIn();
    $this->get('/suitecrm/callback?state=wrong&code=the-code')->assertStatus(400);

    startSignIn();
    $this->get('/suitecrm/callback?code=the-code')->assertStatus(400);
    $crm->assertNothingSent();

    $sent = startSignIn();
    $answer = '/suitecrm/callback?'.http_build_query(['state' => $sent['state'], 'code' => 'the-code']);
    $this->get($answer)->assertRedirect('/');
    $this->get($answer)->assertStatus(400);
    expect(sentCount($crm, TokenRequest::class))->toBe(1);
});

it('explains a refusal by the person', function (): void {
    $crm = fakeSuiteCrm();
    $sent = startSignIn();

    $this->get('/suitecrm/callback?'.http_build_query(['state' => $sent['state'], 'error' => 'access_denied']))
        ->assertForbidden()->assertSee('Vous avez refusé');

    $crm->assertNothingSent();
    $this->assertGuest('web');
});

it('shows a page when SuiteCRM fails, without its text nor the code in the log', function (array $responses, int $status, string $text): void {
    $logs = recordLogs();
    fakeSuiteCrm($responses);
    $sent = startSignIn();

    $this->get('/suitecrm/callback?'.http_build_query(['state' => $sent['state'], 'code' => 'the-code']))
        ->assertStatus($status)->assertSee($text)->assertDontSee('SECRET-TEXT');

    expect(implode("\n", (array) $logs))->not->toContain('the-code')->not->toContain('SECRET-TEXT');
    $this->assertGuest('web');
})->with([
    'code refused' => [fn () => [TokenRequest::class => tokenError('invalid_request', 400, 'SECRET-TEXT')], 400, 'SuiteCRM a refusé la connexion'],
    'wrong secret' => [fn () => [TokenRequest::class => tokenError('invalid_client', 401, 'SECRET-TEXT')], 500, 'Service mal réglé'],
    'down' => [fn () => [TokenRequest::class => MockResponse::make('SECRET-TEXT', 502)], 503, 'SuiteCRM ne répond pas'],
    'no identity' => [fn () => [TokenRequest::class => tokenResponse(), CurrentUserRequest::class => apiError('SECRET-TEXT')], 400, 'SuiteCRM a refusé la connexion'],
]);

it('signs a returning person in without a second account', function (): void {
    $user = User::factory()->disconnected()->create(['suitecrm_user_id' => 'crm-user-1']);
    fakeSuiteCrm([TokenRequest::class => tokenResponse()]);
    $sent = startSignIn();

    $this->get('/suitecrm/callback?'.http_build_query(['state' => $sent['state'], 'code' => 'c']))->assertRedirect('/');

    expect(User::query()->count())->toBe(1)->and($user->fresh()->isConnectedToSuiteCrm())->toBeTrue();
});

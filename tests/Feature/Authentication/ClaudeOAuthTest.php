<?php

use App\Http\Integrations\SuiteCrm\Requests\CurrentUserRequest;
use App\Http\Integrations\SuiteCrm\Requests\TokenRequest;
use App\Models\User;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;
use Saloon\Http\Faking\MockResponse;

const CLAUDE_CALLBACK = 'https://claude.ai/api/mcp/auth_callback';

function registerClaude(string $callback = CLAUDE_CALLBACK): TestResponse
{
    return test()->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => [$callback]]);
}

/**
 * The whole exchange, as Claude does it, by a person already signed in.
 *
 * @return array{access_token: string, refresh_token: string}
 */
function connectClaude(User $user): array
{
    $clientId = registerClaude()->assertCreated()->json('client_id');
    $verifier = Str::random(64);

    auth()->shouldUse('web');
    test()->actingAs($user, 'web')->get('/oauth/authorize?'.http_build_query([
        'response_type' => 'code',
        'client_id' => $clientId,
        'redirect_uri' => CLAUDE_CALLBACK,
        'state' => 'claude-state',
        'scope' => 'mcp:use',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
    ]))->assertOk()->assertSee('Claude demande l’accès à SuiteCRM')->assertSee('claude.ai');

    $location = test()->post('/oauth/authorize', [
        'state' => 'claude-state', 'client_id' => $clientId, 'auth_token' => session('authToken'),
    ])->assertRedirect()->headers->get('Location');
    parse_str((string) parse_url($location, PHP_URL_QUERY), $answer);

    expect($location)->toStartWith(CLAUDE_CALLBACK)->and($answer['state'])->toBe('claude-state');

    $tokens = test()->post('/oauth/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $clientId,
        'redirect_uri' => CLAUDE_CALLBACK,
        'code' => $answer['code'],
        'code_verifier' => $verifier,
    ])->assertOk()->json();

    return $tokens;
}

function callMcp(?string $token, string $tool = 'suitecrm-whoami'): TestResponse
{
    // One application for several requests: forget who made the last one.
    auth('api')->forgetUser();

    return test()->postJson('/mcp', [
        'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $tool, 'arguments' => (object) []],
    ], $token === null ? [] : ['Authorization' => "Bearer {$token}"]);
}

it('answers 401 without a valid token, and says where to sign in', function (?string $token): void {
    $header = callMcp($token)->assertUnauthorized()->headers->get('WWW-Authenticate');

    expect($header)->toContain('Bearer')
        ->toContain('https://suite-mcp.test/.well-known/oauth-protected-resource/mcp');
})->with(['none' => null, 'made up' => 'nope']);

it('publishes its OAuth metadata', function (): void {
    $this->getJson('/.well-known/oauth-protected-resource/mcp')->assertOk()->assertJson([
        'resource' => 'https://suite-mcp.test/mcp',
        'authorization_servers' => ['https://suite-mcp.test'],
        'scopes_supported' => ['mcp:use'],
    ]);
    $this->getJson('/.well-known/oauth-authorization-server')->assertOk()->assertJson([
        'issuer' => 'https://suite-mcp.test',
        'authorization_endpoint' => 'https://suite-mcp.test/oauth/authorize',
        'registration_endpoint' => 'https://suite-mcp.test/oauth/register',
        'code_challenge_methods_supported' => ['S256'],
    ]);
});

it('registers only the clients that send people back to a known place', function (string $callback, int $status): void {
    registerClaude($callback)->assertStatus($status);
})->with([
    'Claude' => [CLAUDE_CALLBACK, 201],
    'Claude Code' => ['http://localhost:53682/callback', 201],
    'the inspector' => ['http://127.0.0.1:6274/oauth/callback', 201],
    'another site' => ['https://evil.test/callback', 400],
    'a look-alike' => ['https://claude.ai.evil.test/callback', 400],
    'a private scheme' => ['cursor://callback', 400],
]);

it('limits the registrations, not the metadata', function (): void {
    config(['mcp.register_rate_limit' => 2]);

    registerClaude()->assertCreated();
    registerClaude()->assertCreated();
    registerClaude()->assertTooManyRequests();
    $this->getJson('/.well-known/oauth-authorization-server')->assertOk();
});

it('sends an unknown person to SuiteCRM before the consent page', function (): void {
    $clientId = registerClaude()->json('client_id');

    $this->get('/oauth/authorize?'.http_build_query([
        'response_type' => 'code', 'client_id' => $clientId, 'redirect_uri' => CLAUDE_CALLBACK,
        'code_challenge' => str_repeat('a', 43), 'code_challenge_method' => 'S256',
    ]))->assertRedirect('/login');
});

it('gives Claude its own token, never those of SuiteCRM', function (): void {
    $user = User::factory()->create(['suitecrm_access_token' => 'access-crm', 'suitecrm_refresh_token' => 'refresh-crm']);
    fakeSuiteCrm();

    $tokens = connectClaude($user);
    $answer = callMcp($tokens['access_token'])->assertOk();

    expect(json_encode($tokens).$answer->getContent())->not->toContain('access-crm')->not->toContain('refresh-crm')
        ->and($answer->json('result.structuredContent.user_name'))->toBe('camille');
});

it('refuses a token without the MCP scope', function (): void {
    Passport::actingAs(User::factory()->create(), []);

    $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])->assertForbidden();
});

it('answers 401 and revokes everything when SuiteCRM refuses the refresh', function (): void {
    $user = User::factory()->create();
    $tokens = connectClaude($user);
    $user->update(['suitecrm_token_expires_at' => now()->subMinute()]);
    fakeSuiteCrm([TokenRequest::class => tokenError('invalid_request', 401)]);

    callMcp($tokens['access_token'])->assertUnauthorized()->assertHeader('WWW-Authenticate');

    expect($user->tokens()->where('revoked', false)->count())->toBe(0);
    $this->post('/oauth/token', [
        'grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'], 'client_id' => $user->tokens()->first()->client_id,
    ])->assertStatus(400);
});

it('answers 401 when the person is refused during the call', function (): void {
    $tokens = connectClaude(User::factory()->create());
    fakeSuiteCrm([CurrentUserRequest::class => apiError('Not found')]);

    callMcp($tokens['access_token'])->assertUnauthorized();
});

it('asks to sign in again when the key of the application was changed', function (): void {
    $user = User::factory()->create(['suitecrm_user_id' => 'crm-user-1']);
    $tokens = connectClaude($user);
    DB::table('users')->update([
        'suitecrm_access_token' => (new Encrypter(random_bytes(32), 'aes-256-cbc'))->encryptString('old'),
        'suitecrm_refresh_token' => (new Encrypter(random_bytes(32), 'aes-256-cbc'))->encryptString('old'),
    ]);
    $crm = fakeSuiteCrm();

    callMcp($tokens['access_token'])->assertUnauthorized()->assertHeader('WWW-Authenticate');
    $crm->assertNothingSent();

    // The new sign-in puts readable tokens over the others.
    User::query()->updateOrCreate(['suitecrm_user_id' => 'crm-user-1'], ['suitecrm_access_token' => 'new', 'suitecrm_refresh_token' => 'new']);
    expect($user->fresh()->isConnectedToSuiteCrm())->toBeTrue();
});

it('keeps the person signed in when SuiteCRM is down', function (): void {
    $user = User::factory()->create();
    $tokens = connectClaude($user);
    $user->update(['suitecrm_token_expires_at' => now()->subMinute()]);
    fakeSuiteCrm([TokenRequest::class => MockResponse::make('', 502)]);

    $answer = callMcp($tokens['access_token'])->assertOk();

    expect($answer->json('result.isError'))->toBeTrue()
        ->and($answer->json('result.content.0.text'))->toContain('SuiteCRM ne répond pas')
        ->and($user->fresh()->isConnectedToSuiteCrm())->toBeTrue();
});

it('limits the calls of each person', function (): void {
    config(['mcp.rate_limit' => 2]);
    fakeSuiteCrm();
    [$first, $second] = [connectClaude(User::factory()->create()), connectClaude(User::factory()->create())];

    callMcp($first['access_token'])->assertOk();
    callMcp($first['access_token'])->assertOk();
    callMcp($first['access_token'])->assertTooManyRequests();
    callMcp($second['access_token'])->assertOk();
});

it('cuts the access from the home page', function (): void {
    $user = User::factory()->create();
    $other = User::factory()->create();
    fakeSuiteCrm();
    [$tokens, $otherTokens] = [connectClaude($user), connectClaude($other)];

    $this->actingAs($user, 'web')->get('/')->assertSee('Déconnecter Claude');
    $this->actingAs($user, 'web')->post('/disconnect')->assertRedirect('/');

    callMcp($tokens['access_token'])->assertUnauthorized();
    callMcp($otherTokens['access_token'])->assertOk();
    expect($user->fresh()->isConnectedToSuiteCrm())->toBeFalse();
});

it('signs out of the pages whoever SuiteCRM no longer accepts', function (): void {
    $this->actingAs(User::factory()->disconnected()->create(), 'web')->get('/')->assertOk()->assertDontSee('Déconnecter Claude');

    $this->assertGuest('web');
});

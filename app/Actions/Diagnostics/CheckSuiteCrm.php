<?php

namespace App\Actions\Diagnostics;

use App\Exceptions\SuiteCrmUnreachable;
use App\Http\Integrations\SuiteCrm\Requests\ListModulesRequest;
use App\Http\Integrations\SuiteCrm\SuiteCrmConnector;
use App\Http\Integrations\SuiteCrm\SuiteCrmOAuth;
use App\Support\Json;
use App\Support\SuiteCrm\Settings;
use Illuminate\Contracts\Foundation\Application;
use Saloon\Exceptions\Request\FatalRequestException;

/**
 * Checks the settings, then what the instance answers without anyone signed in:
 * is it there, does it have its API keys, does it accept the OAuth client.
 * Stops at the first step that fails: the next ones depend on it.
 */
final readonly class CheckSuiteCrm
{
    public function __construct(
        private Settings $settings,
        private SuiteCrmOAuth $oauth,
        private Application $app,
    ) {}

    /**
     * @return list<string> Keys of lang/fr/diagnostics.php, empty when all is well
     */
    public function handle(): array
    {
        $problems = $this->settings->problems($this->app->environment('local'));

        if ($problems !== []) {
            return $problems;
        }

        $problem = $this->apiProblem() ?? $this->clientProblem();

        return $problem === null ? [] : [$problem];
    }

    /**
     * Without a token, an API in working order answers 401 with an OAuth error;
     * without its keys, SuiteCRM fails before that.
     */
    private function apiProblem(): ?string
    {
        try {
            $response = (new SuiteCrmConnector($this->settings))->send(new ListModulesRequest);
        } catch (FatalRequestException) {
            return 'unreachable';
        }

        return match (true) {
            $response->status() === 401 && Json::string(json_decode($response->body(), true), 'error') === 'access_denied' => null,
            $response->redirect(), $response->status() === 404 => 'not_suitecrm',
            default => 'api_keys_missing',
        };
    }

    private function clientProblem(): ?string
    {
        try {
            return match ($this->oauth->probeClient()) {
                // The client is accepted, the made-up code is not.
                'invalid_request', 'invalid_grant' => $this->oauth->probeClient(route('suitecrm.callback')) === 'invalid_client'
                    ? 'redirect_uri_refused'
                    : null,
                'invalid_client' => 'client_refused',
                'unknown_error' => 'client_unknown',
                default => 'api_keys_missing',
            };
        } catch (SuiteCrmUnreachable) {
            return 'unreachable';
        }
    }
}

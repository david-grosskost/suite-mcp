<?php

namespace App\Http\Integrations\SuiteCrm;

use App\Actions\Authentication\DisconnectUser;
use App\Actions\Authentication\RenewSuiteCrmTokens;
use App\Exceptions\ConnectionLost;
use App\Exceptions\RecordNotFound;
use App\Exceptions\SuiteCrmAccessDenied;
use App\Exceptions\SuiteCrmRejected;
use App\Exceptions\SuiteCrmUnreachable;
use App\Exceptions\ToolException;
use App\Exceptions\WriteOutcomeUnknown;
use App\Http\Integrations\SuiteCrm\Requests\WriteRequest;
use App\Models\User;
use App\Support\Json;
use App\Support\SuiteCrm\Settings;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Calls the API as a person, with their own tokens, renewed when needed. Every
 * failure becomes an exception that holds nothing of SuiteCRM's answer.
 */
final readonly class SuiteCrmClient
{
    public function __construct(
        private Settings $settings,
        private RenewSuiteCrmTokens $tokens,
        private DisconnectUser $disconnect,
    ) {}

    /**
     * @return array<array-key, mixed> The JSON:API document
     */
    public function send(User $user, Request $request): array
    {
        $token = $this->tokens->handle($user);
        $response = $this->sendWith($token, $request);

        // Refused before its end (revoked, or another key): a single new try. A
        // writing did not run either: the token is checked first.
        if ($response->status() === 401) {
            $response = $this->sendWith($this->tokens->handle($user, refused: $token), $request);
        }

        $document = json_decode($response->body(), true);

        if ($response->successful() && is_array($document)) {
            return $document;
        }

        $failure = $this->failure($response, $document, $request);

        if ($failure instanceof ConnectionLost) {
            $this->disconnect->handle($user);
        }

        throw $failure;
    }

    private function sendWith(#[\SensitiveParameter] string $token, Request $request): Response
    {
        try {
            return (new SuiteCrmConnector($this->settings, $token))->send(clone $request);
        } catch (FatalRequestException) {
            throw $this->noAnswer($request);
        }
    }

    /**
     * SuiteCRM answers 400 to nearly everything: only its text tells why. That
     * text is read here and goes no further.
     */
    private function failure(Response $response, mixed $document, Request $request): ToolException
    {
        if ($response->status() === 401) {
            return new ConnectionLost;
        }

        if ($response->status() !== 400 && ! $response->clientError()) {
            return $this->noAnswer($request);
        }

        $detail = Json::string($document, 'errors.detail');

        return match (true) {
            // Exactly this text: the person was disabled in SuiteCRM.
            $detail === 'Not found' => new ConnectionLost,
            preg_match('/AccessDenied|Not Allowed|does not have access/i', $detail) === 1 => new SuiteCrmAccessDenied,
            preg_match('/with id .* is not found/i', $detail) === 1 => new RecordNotFound,
            default => new SuiteCrmRejected,
        };
    }

    private function noAnswer(Request $request): ToolException
    {
        return $request instanceof WriteRequest ? new WriteOutcomeUnknown : new SuiteCrmUnreachable;
    }
}

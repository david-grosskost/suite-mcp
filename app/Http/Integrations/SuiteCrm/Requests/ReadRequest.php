<?php

namespace App\Http\Integrations\SuiteCrm\Requests;

use Saloon\Enums\Method;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Request;

/**
 * A reading: sent again once if SuiteCRM does not answer or fails. A writing is
 * never sent twice.
 */
abstract class ReadRequest extends Request
{
    protected Method $method = Method::GET;

    public ?int $tries = 2;

    public ?int $retryInterval = 300;

    public ?bool $throwOnMaxTries = false;

    public function handleRetry(FatalRequestException|RequestException $exception, Request $request): bool
    {
        return $exception instanceof FatalRequestException || $exception->getStatus() >= 500;
    }
}

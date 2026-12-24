<?php

namespace App\Support\Writing;

use App\Exceptions\ToolException;
use App\Models\User;
use App\Support\Json;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

/**
 * The tokens that tie a writing to its preview: used once, for ten minutes, by
 * the same person, for exactly the same content on an unchanged record. Only
 * fingerprints are kept, no value of the CRM.
 */
final class Confirmations
{
    public const int MINUTES = 10;

    public function issue(User $user, WritePlan $plan): string
    {
        $token = Str::random(40);

        Cache::put($this->key($user, $token), [
            'content' => $this->fingerprint($plan->content()),
            'record' => $this->fingerprint($plan->recordState()),
        ], now()->addMinutes(self::MINUTES));

        return $token;
    }

    /**
     * Uses the token up, whether it matches or not.
     */
    public function redeem(User $user, WritePlan $plan, #[\SensitiveParameter] string $token): void
    {
        $key = $this->key($user, $token);
        $expected = Cache::get($key);

        // "add" succeeds once only, even for two calls at the same time.
        if (! is_array($expected) || ! Cache::add("{$key}:used", true, now()->addMinutes(self::MINUTES + 1))) {
            throw new ToolException('confirmation_expired');
        }

        Cache::forget($key);

        if (! hash_equals(Json::string($expected, 'content'), $this->fingerprint($plan->content()))) {
            throw new ToolException('confirmation_mismatch');
        }

        if (! hash_equals(Json::string($expected, 'record'), $this->fingerprint($plan->recordState()))) {
            throw new ToolException('record_changed');
        }
    }

    private function key(User $user, #[\SensitiveParameter] string $token): string
    {
        return "suitecrm:{$user->id}:confirmation:".hash('sha256', $token);
    }

    /**
     * @param  array<array-key, mixed>  $content
     */
    private function fingerprint(array $content): string
    {
        return hash_hmac('sha256', serialize($content), Config::string('app.key'));
    }
}

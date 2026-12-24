<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'suitecrm_user_id' => (string) Str::uuid(),
            'user_name' => fake()->unique()->userName(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'suitecrm_access_token' => 'access-'.Str::random(20),
            'suitecrm_refresh_token' => 'refresh-'.Str::random(20),
            'suitecrm_token_expires_at' => now()->addHour(),
        ];
    }

    /**
     * SuiteCRM's access token is over: the next call has to refresh it.
     */
    public function expired(): static
    {
        return $this->state(['suitecrm_token_expires_at' => now()->subMinute()]);
    }

    /**
     * SuiteCRM refused this person's tokens: they have to sign in again.
     */
    public function disconnected(): static
    {
        return $this->state([
            'suitecrm_access_token' => null,
            'suitecrm_refresh_token' => null,
            'suitecrm_token_expires_at' => null,
        ]);
    }
}

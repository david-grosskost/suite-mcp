<?php

namespace App\Models;

use App\Casts\EncryptedToken;
use Database\Factories\UserFactory;
use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * A person of SuiteCRM who signed in here. Their SuiteCRM tokens are encrypted
 * and never leave the server.
 *
 * @property int $id
 * @property string $suitecrm_user_id
 * @property string $user_name
 * @property string $name
 * @property string|null $email
 * @property string|null $suitecrm_access_token
 * @property string|null $suitecrm_refresh_token
 * @property Carbon|null $suitecrm_token_expires_at
 */
class User extends Model implements AuthenticatableContract, OAuthenticatable
{
    use Authenticatable, HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'suitecrm_user_id',
        'user_name',
        'name',
        'email',
        'suitecrm_access_token',
        'suitecrm_refresh_token',
        'suitecrm_token_expires_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'suitecrm_access_token',
        'suitecrm_refresh_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'suitecrm_access_token' => EncryptedToken::class,
            'suitecrm_refresh_token' => EncryptedToken::class,
            'suitecrm_token_expires_at' => 'datetime',
        ];
    }

    /**
     * Whether SuiteCRM can still be called for this person.
     */
    public function isConnectedToSuiteCrm(): bool
    {
        return $this->suitecrm_access_token !== null && $this->suitecrm_refresh_token !== null;
    }

    /**
     * No "remember me", hence no such column.
     */
    public function getRememberTokenName(): string
    {
        return '';
    }
}

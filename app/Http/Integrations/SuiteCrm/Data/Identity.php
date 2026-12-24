<?php

namespace App\Http\Integrations\SuiteCrm\Data;

use App\Exceptions\SuiteCrmRejected;
use App\Support\Json;
use App\Support\SuiteCrm\Text;

/**
 * The person signed in. SuiteCRM returns nearly their whole record: only what
 * is needed to name them is kept.
 */
final readonly class Identity
{
    public function __construct(
        public string $id,
        public string $userName,
        public string $name,
        public ?string $email,
    ) {}

    /**
     * @param  array<array-key, mixed>  $document
     */
    public static function fromResponse(array $document): self
    {
        $id = Json::string($document, 'data.id');
        $userName = Text::decode(Json::string($document, 'data.attributes.user_name'));

        if ($id === '' || $userName === '') {
            throw new SuiteCrmRejected;
        }

        $name = Text::decode(Json::string($document, 'data.attributes.full_name'));
        $email = Text::decode(Json::string($document, 'data.attributes.email1'));

        return new self($id, $userName, $name === '' ? $userName : $name, $email === '' ? null : $email);
    }
}

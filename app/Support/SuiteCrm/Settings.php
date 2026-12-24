<?php

namespace App\Support\SuiteCrm;

use Illuminate\Support\Facades\Config;

/**
 * The SuiteCRM instance served here, as set in the .env.
 */
final readonly class Settings
{
    public function __construct(
        public string $url,
        private string $internalUrl,
        public string $clientId,
        public string $clientSecret,
        public bool $writesEnabled,
        public int $connectTimeout,
        public int $timeout,
        public int $metadataTtl,
        public int $pageSize,
        public int $maxPageSize,
        public int $maxTextLength,
        public int $maxTextLengthSingle,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            url: rtrim(self::text('url'), '/'),
            internalUrl: rtrim(self::text('internal_url'), '/'),
            clientId: self::text('client_id'),
            clientSecret: self::text('client_secret'),
            writesEnabled: Config::boolean('suitecrm.writes_enabled'),
            connectTimeout: Config::integer('suitecrm.connect_timeout'),
            timeout: Config::integer('suitecrm.timeout'),
            metadataTtl: Config::integer('suitecrm.metadata_ttl'),
            pageSize: Config::integer('suitecrm.page_size'),
            maxPageSize: Config::integer('suitecrm.max_page_size'),
            maxTextLength: Config::integer('suitecrm.max_text_length'),
            maxTextLengthSingle: Config::integer('suitecrm.max_text_length_single'),
        );
    }

    /**
     * Address of the API for the calls made by this server.
     */
    public function apiUrl(): string
    {
        return ($this->internalUrl === '' ? $this->url : $this->internalUrl).'/legacy/Api';
    }

    /**
     * Page of SuiteCRM where a person accepts, opened by their browser.
     */
    public function authorizationUrl(): string
    {
        return $this->url.'/legacy/index.php';
    }

    /**
     * Page of a record. SuiteCRM sends this address on to its own.
     */
    public function recordUrl(string $module, string $id): string
    {
        return $this->url.'/index.php?'.http_build_query([
            'module' => $module,
            'action' => 'DetailView',
            'record' => $id,
        ]);
    }

    /**
     * What is missing or dangerous in the settings: keys of
     * lang/fr/diagnostics.php.
     *
     * @return list<string>
     */
    public function problems(bool $local): array
    {
        return array_keys(array_filter([
            'url_missing' => $this->url === '',
            'url_invalid' => $this->url !== '' && ! self::isAddress($this->url),
            'url_not_https' => ! $local && self::isAddress($this->url) && ! str_starts_with($this->url, 'https://'),
            'internal_url_invalid' => $this->internalUrl !== '' && ! self::isAddress($this->internalUrl),
            'client_id_missing' => $this->clientId === '',
            'client_secret_missing' => $this->clientSecret === '',
        ]));
    }

    private static function isAddress(string $url): bool
    {
        return preg_match('#^https?://[^/\s?\#@]+$#', $url) === 1;
    }

    /**
     * An empty line of the .env may be read as null.
     */
    private static function text(string $key): string
    {
        $value = config("suitecrm.{$key}");

        return is_string($value) ? trim($value) : '';
    }
}

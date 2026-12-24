<?php

use App\Support\SuiteCrm\Settings;

function settings(string $url = 'https://crm.test', string $internalUrl = '', string $id = 'id', string $secret = 'secret'): Settings
{
    return new Settings($url, $internalUrl, $id, $secret, false, 5, 20, 300, 20, 50, 1000, 8000);
}

it('accepts complete settings', function (): void {
    expect(settings()->problems(local: false))->toBe([]);
});

it('names each problem', function (Settings $settings, bool $local, array $problems): void {
    expect($settings->problems($local))->toBe($problems);
})->with([
    'nothing set' => [fn () => settings('', '', '', ''), true, ['url_missing', 'client_id_missing', 'client_secret_missing']],
    'a path in the address' => [fn () => settings('https://crm.test/index.php'), false, ['url_invalid']],
    'a password in the address' => [fn () => settings('https://a:b@crm.test'), false, ['url_invalid']],
    'http in production' => [fn () => settings('http://crm.test'), false, ['url_not_https']],
    'http in local' => [fn () => settings('http://crm.test'), true, []],
    'a wrong internal address' => [fn () => settings(internalUrl: 'crm'), true, ['internal_url_invalid']],
]);

it('calls the internal address, and sends the browser to the public one', function (): void {
    $settings = settings(internalUrl: 'http://crm-app');

    expect($settings->apiUrl())->toBe('http://crm-app/legacy/Api')
        ->and($settings->authorizationUrl())->toBe('https://crm.test/legacy/index.php');
});

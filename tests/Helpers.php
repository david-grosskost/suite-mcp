<?php

/*
 * Simulated answers of SuiteCRM 8.10, as recorded on a local instance.
 */

use App\Http\Integrations\SuiteCrm\Requests\CurrentUserRequest;
use App\Http\Integrations\SuiteCrm\Requests\ListFieldsRequest;
use App\Http\Integrations\SuiteCrm\Requests\ListModulesRequest;
use App\Mcp\Servers\SuiteCrmServer;
use App\Models\User;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Mcp\Server\Tool;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;

/**
 * @param  array<class-string, mixed>  $responses
 */
function fakeSuiteCrm(array $responses = []): MockClient
{
    MockClient::destroyGlobal();

    return MockClient::global([
        ListModulesRequest::class => modulesResponse(),
        ListFieldsRequest::class => fn (PendingRequest $request): MockResponse => fieldsResponse($request->getRequest()->module),
        CurrentUserRequest::class => currentUserResponse(),
        ...$responses,
    ]);
}

function tokenResponse(string $suffix = 'new'): MockResponse
{
    return MockResponse::make([
        'token_type' => 'Bearer',
        'expires_in' => 3600,
        'access_token' => "access-{$suffix}",
        'refresh_token' => "refresh-{$suffix}",
    ]);
}

function tokenError(string $error, int $status, string $description = ''): MockResponse
{
    return MockResponse::make(['error' => $error, 'error_description' => $description, 'message' => $description], $status);
}

function apiError(string $detail, int $status = 400): MockResponse
{
    return MockResponse::make(['errors' => ['status' => $status, 'title' => null, 'detail' => $detail]], $status);
}

function unauthorized(): MockResponse
{
    return tokenError('access_denied', 401, 'The resource owner or authorization server denied the request.');
}

function currentUserResponse(string $id = 'crm-user-1', string $userName = 'camille', string $name = 'Camille Martin'): MockResponse
{
    return MockResponse::make(['data' => ['type' => 'User', 'id' => $id, 'attributes' => [
        'user_name' => $userName,
        'full_name' => $name,
        'email1' => 'camille@example.test',
        'user_hash' => 'HASH-MUST-NOT-LEAK',
        'phone_mobile' => '+33 6 00 00 00 00',
    ]]]);
}

function modulesResponse(): MockResponse
{
    $all = ['access', 'delete', 'edit', 'export', 'import', 'list', 'massupdate', 'view'];
    $modules = [];

    foreach (['Accounts' => 'Comptes', 'Contacts' => 'Contacts', 'Leads' => 'Prospects', 'Opportunities' => 'Affaires',
        'Calls' => 'Appels', 'Meetings' => 'R&eacute;unions', 'Tasks' => 'T&acirc;ches', 'Notes' => 'Notes', 'Users' => 'Utilisateurs',
        'AOS_Quotes' => 'Devis'] as $name => $label) {
        $modules[$name] = ['label' => $label, 'access' => $all];
    }

    $modules['Cases'] = ['label' => 'Tickets', 'access' => ['access', 'list', 'view']];

    return MockResponse::make(['data' => ['type' => 'modules', 'attributes' => $modules]]);
}

function fieldsResponse(string $module): MockResponse
{
    $field = fn (string $type, array $more = []): array => ['type' => $type, 'dbType' => 'varchar', 'required' => false, ...$more];
    $link = fn (string $relationship): array => ['type' => 'link', 'source' => 'non-db', 'relationship' => $relationship];

    $fields = [
        'id' => $field('id', ['required' => true]),
        'name' => $field('name', ['required' => true, 'len' => 150]),
        'date_entered' => $field('datetime'),
        'date_modified' => $field('datetime'),
        'modified_user_id' => $field('assigned_user_name'),
        'created_by' => $field('assigned_user_name'),
        'deleted' => $field('bool'),
        'description' => $field('text'),
        'assigned_user_id' => $field('relate'),
        'assigned_user_name' => $field('relate', ['source' => 'non-db']),
        'assigned_user_link' => $link('users'),
        'created_by_link' => $link('created_by'),
        'SecurityGroups' => $link('securitygroups'),
    ];

    $fields += match ($module) {
        'Accounts' => [
            'industry' => $field('enum', ['len' => 50]),
            'phone_office' => $field('phone', ['len' => 100]),
            'email1' => $field('varchar', ['source' => 'non-db']),
            'portal_password_c' => $field('varchar', ['source' => 'custom_fields']),
            'segments_c' => $field('multienum', ['source' => 'custom_fields']),
            'contacts' => $link('accounts_contacts'),
            'opportunities' => $link('accounts_opportunities'),
            'calls' => $link('account_calls'),
            'meetings' => $link('account_meetings'),
            'tasks' => $link('account_tasks'),
            'notes' => $link('account_notes'),
            'aos_quotes' => $link('account_aos_quotes'),
        ],
        'Contacts', 'Leads' => [
            'first_name' => $field('varchar', ['len' => 100]),
            'last_name' => $field('varchar', ['len' => 100, 'required' => true]),
            'email1' => $field('varchar', ['source' => 'non-db']),
            'accounts' => $link('accounts_contacts'),
            'calls' => $link('calls_contacts'),
            'meetings' => $link('meetings_contacts'),
            'tasks' => $link('contact_tasks'),
            'tasks_parent' => $link('contact_tasks_parent'),
            'notes' => $link('contact_notes'),
        ],
        'Opportunities' => [
            'amount' => $field('currency', ['required' => true]),
            'sales_stage' => $field('enum', ['required' => true]),
            'date_closed' => $field('date', ['required' => true]),
            'account_id' => $field('id', ['source' => 'non-db']),
            'accounts' => $link('accounts_opportunities'),
            'contacts' => $link('opportunities_contacts'),
        ],
        'Calls', 'Meetings' => [
            'date_start' => $field('datetimecombo', ['required' => true]),
            'date_end' => $field('datetimecombo'),
            'duration_hours' => $field('int'),
            'duration_minutes' => $field('int'),
            'status' => $field('enum'),
            'direction' => $field('enum'),
            'parent_type' => $field('parent_type'),
            'parent_id' => $field('id'),
            'contacts' => $link('calls_contacts'),
            'leads' => $link('calls_leads'),
        ],
        'Tasks' => [
            'date_start' => $field('datetimecombo'),
            'date_due' => $field('datetimecombo'),
            'status' => $field('enum', ['required' => true]),
            'priority' => $field('enum', ['required' => true]),
            'parent_type' => $field('parent_type'),
            'parent_id' => $field('id'),
            'contact_id' => $field('id'),
        ],
        'Notes' => [
            'filename' => $field('file'),
            'parent_type' => $field('parent_type'),
            'parent_id' => $field('id'),
            'contact_id' => $field('id'),
        ],
        default => [],
    };

    return MockResponse::make(['data' => ['type' => 'fields', 'attributes' => $fields]]);
}

/**
 * @param  array<string, mixed>  $attributes
 * @return array<string, mixed>
 */
function recordData(string $type, string $id, array $attributes = []): array
{
    return ['type' => $type, 'id' => $id, 'attributes' => $attributes];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function recordResponse(string $type, string $id, array $attributes = []): MockResponse
{
    return MockResponse::make(['data' => recordData($type, $id, $attributes)]);
}

/**
 * A page of records, with the counts SuiteCRM adds, which must never go out.
 *
 * @param  list<array<string, mixed>>  $records
 */
function listResponse(array $records, int $totalPages = 777): MockResponse
{
    return MockResponse::make(['meta' => ['total-pages' => $totalPages, 'records-on-this-page' => count($records)], 'data' => $records]);
}

/**
 * Everything written in the log, as text, to look for what must not be there.
 *
 * @return ArrayObject<int, string>
 */
function recordLogs(): ArrayObject
{
    $lines = new ArrayObject;
    Event::listen(MessageLogged::class, function (MessageLogged $event) use ($lines): void {
        $lines->append($event->message.' '.json_encode(array_map(
            fn (mixed $value): mixed => $value instanceof Throwable ? $value->getMessage() : $value,
            $event->context,
        ), JSON_UNESCAPED_UNICODE));
    });

    return $lines;
}

/**
 * How many times a kind of request was sent.
 */
function sentCount(MockClient $client, string $request): int
{
    return count(array_filter(
        $client->getRecordedResponses(),
        fn ($response): bool => $response->getPendingRequest()->getRequest() instanceof $request,
    ));
}

/**
 * Calls a tool as a person: a new one unless told.
 *
 * @param  class-string<Tool>  $tool
 * @param  array<string, mixed>  $arguments
 */
function callTool(string $tool, array $arguments = [], ?User $user = null): TestResponse
{
    return SuiteCrmServer::actingAs($user ?? User::factory()->create(), 'api')->tool($tool, $arguments);
}

<?php

use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\Requests\GetRelatedRecordsRequest;
use App\Http\Integrations\SuiteCrm\Requests\ListFieldsRequest;
use App\Http\Integrations\SuiteCrm\Requests\ListModulesRequest;
use App\Http\Integrations\SuiteCrm\Requests\ListRecordsRequest;
use App\Mcp\Tools\CompareRecordsTool;
use App\Mcp\Tools\DescribeModuleTool;
use App\Mcp\Tools\FindByEmailTool;
use App\Mcp\Tools\FindByNameOrPhoneTool;
use App\Mcp\Tools\GetRecordActivitiesTool;
use App\Mcp\Tools\GetRecordTool;
use App\Mcp\Tools\GetRelatedRecordsTool;
use App\Mcp\Tools\ListFieldValuesTool;
use App\Mcp\Tools\ListModulesTool;
use App\Mcp\Tools\SearchRecordsTool;
use App\Mcp\Tools\WhoAmITool;
use App\Models\User;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;

it('says who the person is, and nothing else of their record', function (): void {
    fakeSuiteCrm();

    callTool(WhoAmITool::class)->assertOk()
        ->assertStructuredContentPath('user_name', 'camille')
        ->assertStructuredContentPath('writes_enabled', false)
        ->assertDontSee(['HASH-MUST-NOT-LEAK', '+33 6 00']);
});

it('lists the modules without those refused to everyone', function (): void {
    fakeSuiteCrm();

    callTool(ListModulesTool::class)->assertOk()
        ->assertSee(['Accounts', 'Réunions'])
        ->assertDontSee('Users');
});

it('describes a module without its secrets nor the links to people', function (): void {
    fakeSuiteCrm();

    callTool(DescribeModuleTool::class, ['module' => 'Accounts'])->assertOk()
        ->assertSee(['industry', 'opportunities'])
        ->assertDontSee(['portal_password_c', 'deleted', 'assigned_user_link', 'created_by_link', 'SecurityGroups']);
});

it('searches with checked filters and always a size', function (): void {
    $crm = fakeSuiteCrm([ListRecordsRequest::class => listResponse([
        recordData('Account', 'a-1', ['name' => 'L&#039;Atelier', 'date_modified' => '2026-07-01T10:30:00+01:00', 'portal_password_c' => 'hunter2']),
    ])]);

    callTool(SearchRecordsTool::class, [
        'module' => 'Accounts',
        'filters' => [
            ['field' => 'name', 'operator' => 'contains', 'value' => "50% d'Été"],
            ['field' => 'date_modified', 'operator' => 'greater_than', 'value' => '2026-07-01T00:00:00+02:00'],
        ],
        'match' => 'any',
        'sort' => 'name',
        'direction' => 'desc',
        'page_size' => 10,
    ])->assertOk()
        ->assertStructuredContentPath('records.0.fields.name', "L'Atelier")
        ->assertStructuredContentPath('records.0.fields.date_modified', '2026-07-01T10:30:00Z')
        ->assertStructuredContentPath('records.0.url', 'https://crm.test/index.php?module=Accounts&action=DetailView&record=a-1')
        ->assertStructuredContentPath('has_more', false)
        ->assertDontSee('hunter2');

    $query = $crm->getLastPendingRequest()->query()->all();
    expect($query['filter'])->toBe([
        'operator' => 'or',
        'name' => ['like' => "%50\\% d'Été%"],
        'date_modified' => ['gt' => '2026-06-30 22:00:00'],
    ])->and($query['page'])->toBe(['size' => 10, 'number' => 1])
        ->and($query['sort'])->toBe('-name');
});

it('says whether there is a next page without SuiteCRM’s count', function (bool $next): void {
    $crm = fakeSuiteCrm([ListRecordsRequest::class => fn (PendingRequest $request): MockResponse => match (true) {
        $request->getRequest()->size === 2 => listResponse([recordData('Account', 'a-1'), recordData('Account', 'a-2')]),
        default => listResponse($next ? [recordData('Account', 'a-7')] : []),
    }]);

    callTool(SearchRecordsTool::class, ['module' => 'Accounts', 'page' => 3, 'page_size' => 2])->assertOk()
        ->assertStructuredContentPath('has_more', $next)
        ->assertDontSee(['777', 'a-7']);

    expect($crm->getLastRequest()->page)->toBe(7);
})->with([true, false]);

it('refuses a page of more than fifty records', function (): void {
    $crm = fakeSuiteCrm();

    callTool(SearchRecordsTool::class, ['module' => 'Accounts', 'page_size' => 51])->assertHasErrors();

    $crm->assertNothingSent();
});

it('refuses a condition it cannot honour', function (array $filters, string $message): void {
    $crm = fakeSuiteCrm();

    callTool(SearchRecordsTool::class, ['module' => 'Accounts', 'filters' => $filters])->assertHasErrors([$message]);

    expect(sentCount($crm, ListRecordsRequest::class))->toBe(0);
})->with([
    'unknown field' => [[['field' => 'nope', 'operator' => 'equals', 'value' => 'x']], 'Champ inconnu'],
    'secret field' => [[['field' => 'portal_password_c', 'operator' => 'starts_with', 'value' => 'a']], 'Champ inconnu'],
    'deleted records' => [[['field' => 'deleted', 'operator' => 'equals', 'value' => '1']], 'Champ inconnu'],
    'the operator itself' => [[['field' => 'operator', 'operator' => 'equals', 'value' => 'or']], 'Champ inconnu'],
    'field not in the database' => [[['field' => 'assigned_user_name', 'operator' => 'equals', 'value' => 'x']], 'ne peut servir'],
    'e-mail field' => [[['field' => 'email1', 'operator' => 'equals', 'value' => 'a@b.test']], 'suitecrm-find-by-email'],
    'e-mail field in the value' => [[['field' => 'name', 'operator' => 'not_equals', 'value' => 'accounts.email1']], 'suitecrm-find-by-email'],
    'twice the same condition' => [[
        ['field' => 'name', 'operator' => 'contains', 'value' => 'a'],
        ['field' => 'name', 'operator' => 'starts_with', 'value' => 'b'],
    ], 'Deux conditions'],
]);

it('refuses a misspelt argument', function (): void {
    callTool(SearchRecordsTool::class, ['module' => 'Accounts', 'filter' => []])->assertHasErrors(['Argument inconnu']);
});

it('finds by e-mail address, without what the person may not read', function (): void {
    $crm = fakeSuiteCrm([
        // SuiteCRM forgets the restrictions of the person here.
        ListRecordsRequest::class => fn (PendingRequest $request): MockResponse => $request->getRequest()->module === 'Contacts'
            ? listResponse([recordData('Contact', 'mine'), recordData('Contact', 'hidden')])
            : listResponse([]),
        GetRecordRequest::class => fn (PendingRequest $request): MockResponse => $request->getRequest()->id === 'mine'
            ? recordResponse('Contact', 'mine', ['name' => 'Léa Nguyen', 'email1' => 'lea@example.test'])
            : apiError('[SuiteCRM] [AccessDeniedException] '),
    ]);

    callTool(FindByEmailTool::class, ['email' => 'lea@example.test'])->assertOk()
        ->assertStructuredContentCount(1, 'records')
        ->assertStructuredContentPath('records.0.fields.name', 'Léa Nguyen')
        ->assertStructuredContentPath('searched_modules', ['Accounts', 'Contacts', 'Leads'])
        ->assertDontSee('hidden');

    expect(sentCount($crm, GetRecordRequest::class))->toBe(2);
});

it('finds a person by their names in any order, in every module at once', function (): void {
    $crm = fakeSuiteCrm([ListRecordsRequest::class => function (PendingRequest $request): MockResponse {
        $sent = $request->getRequest();
        $match = $sent->module === 'Contacts' && ($sent->filter['last_name']['like'] ?? '') === "%D'Arc%";

        return listResponse($match ? [recordData('Contact', 'c-1', ['name' => 'Léa D&#039;Arc'])] : []);
    }]);

    callTool(FindByNameOrPhoneTool::class, ['query' => "  D'Arc   Léa "])->assertOk()
        ->assertStructuredContentCount(1, 'records')
        ->assertStructuredContentPath('records.0.fields.name', "Léa D'Arc")
        ->assertStructuredContentPath('searched_modules', ['Accounts', 'Contacts', 'Leads'])
        ->assertStructuredContentPath('incomplete_modules', []);

    $crm->assertSent(fn ($request): bool => $request instanceof ListRecordsRequest && $request->module === 'Contacts'
        && $request->filter === ['first_name' => ['like' => '%Léa%'], 'last_name' => ['like' => "%D'Arc%"]]);
    $crm->assertSent(fn ($request): bool => $request instanceof ListRecordsRequest && $request->module === 'Accounts'
        && $request->filter === ['name' => ['like' => "%D'Arc Léa%"]]);
});

it('finds a phone number however it was typed', function (string $query): void {
    $crm = fakeSuiteCrm([ListRecordsRequest::class => fn (PendingRequest $request): MockResponse => $request->getRequest()->module === 'Accounts'
        ? listResponse([
            recordData('Account', 'good', ['name' => 'Atelier', 'phone_office' => '+33 (0)1 23.45 67-89']),
            // Has these digits in this order, among others.
            recordData('Account', 'wrong', ['name' => 'Autre', 'phone_office' => '1 02 03 04 05 06 07 08 09']),
        ])
        : listResponse([])]);

    callTool(FindByNameOrPhoneTool::class, ['query' => $query])->assertOk()
        ->assertStructuredContentCount(1, 'records')
        ->assertStructuredContentPath('records.0.id', 'good');

    $crm->assertSent(fn ($request): bool => $request instanceof ListRecordsRequest
        && $request->filter === ['phone_office' => ['like' => '%1%2%3%4%5%6%7%8%9%']]);
})->with(['01 23 45 67 89', '+33123456789', '0033 1 23 45 67 89', '(01) 23-45.67/89']);

it('says when a name is too common, and refuses what is too short', function (): void {
    fakeSuiteCrm([ListRecordsRequest::class => fn (PendingRequest $request): MockResponse => listResponse($request->getRequest()->module === 'Accounts'
        ? array_map(fn (int $number): array => recordData('Account', "a-{$number}"), range(1, 11))
        : [])]);

    callTool(FindByNameOrPhoneTool::class, ['query' => 'Atelier'])->assertOk()
        ->assertStructuredContentCount(10, 'records')
        ->assertStructuredContentPath('incomplete_modules', ['Accounts']);
    callTool(FindByNameOrPhoneTool::class, ['query' => '01 23'])->assertHasErrors(['Numéro trop court']);
    callTool(FindByNameOrPhoneTool::class, ['query' => 'x email1 y'])->assertHasErrors(['suitecrm-find-by-email']);
});

it('closes the modules named in the .env, on top of the others', function (): void {
    config(['suitecrm.extra_denied_modules' => ['aos_quotes', 'Leads']]);
    $crm = fakeSuiteCrm([ListRecordsRequest::class => listResponse([])]);

    callTool(DescribeModuleTool::class, ['module' => 'AOS_Quotes'])->assertHasErrors(['Module refusé']);
    callTool(DescribeModuleTool::class, ['module' => 'Users'])->assertHasErrors(['Module refusé']);
    callTool(FindByNameOrPhoneTool::class, ['query' => 'Martin'])->assertStructuredContentPath('searched_modules', ['Accounts', 'Contacts']);
});

it('reads a record, texts cut and secrets left out', function (): void {
    fakeSuiteCrm([GetRecordRequest::class => recordResponse('Account', 'a-1', [
        'name' => 'Atelier', 'industry' => '', 'description' => str_repeat('é', 9000), 'portal_password_c' => 'hunter2',
        'field_not_described' => 'surprise', 'segments_c' => '^vip^,^local^',
    ])]);

    callTool(GetRecordTool::class, ['module' => 'Accounts', 'id' => 'a-1'])->assertOk()
        ->assertStructuredContentPath('fields.description', str_repeat('é', 8000).'…')
        ->assertStructuredContentPath('truncated_fields', ['description'])
        ->assertStructuredContentPath('fields.segments_c', ['vip', 'local'])
        ->assertStructuredContentMissingPath('fields.industry')
        ->assertDontSee(['hunter2', 'surprise']);
});

it('reads the linked records of modules allowed only', function (): void {
    fakeSuiteCrm([GetRelatedRecordsRequest::class => listResponse([
        recordData('Opportunity', 'o-1', ['name' => 'Refonte', 'amount' => '1200', 'sales_stage' => 'Prospecting']),
    ], totalPages: 777)]);

    callTool(GetRelatedRecordsTool::class, ['module' => 'Accounts', 'id' => 'a-1', 'link' => 'opportunities'])->assertOk()
        ->assertStructuredContentPath('records.0.module', 'Opportunities')
        ->assertStructuredContentPath('records.0.fields.amount', 1200)
        ->assertStructuredContentPath('has_more', true)
        ->assertDontSee('777');
});

it('refuses a link that leads to people, whatever its name', function (): void {
    $crm = fakeSuiteCrm([GetRelatedRecordsRequest::class => listResponse([recordData('User', 'u-1', ['name' => 'SECRET-PERSON'])])]);

    callTool(GetRelatedRecordsTool::class, ['module' => 'Accounts', 'id' => 'a-1', 'link' => 'assigned_user_link'])
        ->assertHasErrors(['Lien refusé']);
    expect(sentCount($crm, GetRelatedRecordsRequest::class))->toBe(0);

    // The name says nothing: the type of the records does.
    callTool(GetRelatedRecordsTool::class, ['module' => 'Accounts', 'id' => 'a-1', 'link' => 'contacts'])
        ->assertHasErrors(['Lien refusé'])->assertDontSee('SECRET-PERSON');
});

it('gathers the activities, the latest first and each one once', function (): void {
    fakeSuiteCrm([GetRelatedRecordsRequest::class => fn (PendingRequest $request): MockResponse => match ($request->getRequest()->link) {
        'calls' => listResponse([recordData('Call', 'c-1', ['name' => 'Appel', 'date_start' => '2026-07-01T10:30:00+01:00'])], 1),
        'meetings' => apiError('[SuiteCRM] [AccessDeniedException] '),
        'tasks', 'tasks_parent' => listResponse([recordData('Task', 't-1', ['name' => 'Relance', 'date_due' => '2026-08-01T10:30:00+01:00'])], 1),
        default => listResponse([], 1),
    }]);

    callTool(GetRecordActivitiesTool::class, ['module' => 'Contacts', 'id' => 'p-1'])->assertOk()
        ->assertStructuredContentCount(2, 'activities')
        ->assertStructuredContentPath('activities.0.id', 't-1')
        ->assertStructuredContentPath('activities.1.date', '2026-07-01T10:30:00Z')
        ->assertStructuredContentPath('unavailable', ['meetings'])
        ->assertStructuredContentPath('has_more', false);
});

it('compares records field by field', function (): void {
    fakeSuiteCrm([GetRecordRequest::class => fn (PendingRequest $request): MockResponse => recordResponse('Account', $request->getRequest()->id, [
        'name' => 'Atelier '.$request->getRequest()->id, 'industry' => 'Media',
    ])]);

    callTool(CompareRecordsTool::class, ['module' => 'Accounts', 'ids' => ['a-1', 'a-2']])->assertOk()
        ->assertStructuredContentPath('differences', [['field' => 'name', 'values' => ['Atelier a-1', 'Atelier a-2']]])
        ->assertStructuredContentPath('identical_fields', ['industry']);
});

it('deduces the values of a drop-down field from the latest records', function (): void {
    $crm = fakeSuiteCrm([ListRecordsRequest::class => listResponse([
        recordData('Opportunity', '1', ['sales_stage' => 'Closed Won']),
        recordData('Opportunity', '2', ['sales_stage' => 'Prospecting']),
        recordData('Opportunity', '3', ['sales_stage' => 'Prospecting']),
        recordData('Opportunity', '4', ['sales_stage' => '']),
    ])]);

    callTool(ListFieldValuesTool::class, ['module' => 'Opportunities', 'field' => 'sales_stage'])->assertOk()
        ->assertStructuredContentPath('values', ['Prospecting', 'Closed Won'])
        ->assertSee('peut être incomplète');
    expect($crm->getLastRequest()->size)->toBe(200);

    callTool(ListFieldValuesTool::class, ['module' => 'Opportunities', 'field' => 'name'])->assertHasErrors(['pas une liste']);
});

it('refuses the same modules in every tool', function (string $tool, array $arguments): void {
    $crm = fakeSuiteCrm();

    foreach (['Users', 'users', 'OAuth2Clients', 'InboundEmail', 'Schedulers'] as $module) {
        callTool($tool, ['module' => $module, ...$arguments])->assertHasErrors(['Module refusé']);
    }
    callTool($tool, ['module' => 'Prospects', ...$arguments])->assertHasErrors(['Module inconnu']);

    expect($crm->getRecordedResponses())->toHaveCount(1);
})->with([
    [DescribeModuleTool::class, []],
    [ListFieldValuesTool::class, ['field' => 'status']],
    [SearchRecordsTool::class, []],
    [FindByEmailTool::class, ['email' => 'a@example.test']],
    [GetRecordTool::class, ['id' => '1']],
    [GetRelatedRecordsTool::class, ['id' => '1', 'link' => 'calls']],
    [GetRecordActivitiesTool::class, ['id' => '1']],
    [CompareRecordsTool::class, ['ids' => ['1', '2']]],
]);

it('keeps the modules and fields of each person apart', function (): void {
    [$first, $second] = User::factory()->count(2)->create();
    $crm = fakeSuiteCrm();

    foreach ([$first, $first, $second] as $user) {
        callTool(DescribeModuleTool::class, ['module' => 'Accounts'], $user)->assertOk();
    }

    expect(sentCount($crm, ListModulesRequest::class))->toBe(2)
        ->and(sentCount($crm, ListFieldsRequest::class))->toBe(2);
});

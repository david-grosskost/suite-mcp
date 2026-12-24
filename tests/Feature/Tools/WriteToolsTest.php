<?php

use App\Http\Integrations\SuiteCrm\Requests\CreateRecordRequest;
use App\Http\Integrations\SuiteCrm\Requests\GetRecordRequest;
use App\Http\Integrations\SuiteCrm\Requests\GetRelatedRecordsRequest;
use App\Http\Integrations\SuiteCrm\Requests\LinkRecordsRequest;
use App\Http\Integrations\SuiteCrm\Requests\ListRecordsRequest;
use App\Http\Integrations\SuiteCrm\Requests\UpdateRecordRequest;
use App\Http\Integrations\SuiteCrm\Requests\WriteRequest;
use App\Mcp\Servers\SuiteCrmServer;
use App\Mcp\Tools\CreateMeetingTool;
use App\Mcp\Tools\CreateNoteTool;
use App\Mcp\Tools\CreateRecordTool;
use App\Mcp\Tools\CreateTaskTool;
use App\Mcp\Tools\LinkRecordsTool;
use App\Mcp\Tools\LogCallTool;
use App\Mcp\Tools\UpdateRecordTool;
use App\Models\User;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;

beforeEach(fn () => config(['suitecrm.writes_enabled' => true]));

/**
 * Asks for a preview and returns its token.
 *
 * @param  array<string, mixed>  $arguments
 */
function previewToken(string $tool, array $arguments, User $user): string
{
    $token = null;
    callTool($tool, $arguments, $user)->assertOk()
        ->assertStructuredContentPath('status', 'preview')
        ->assertStructuredContentPath('confirmation_token', function (string $value) use (&$token): bool {
            $token = $value;

            return true;
        });

    return $token;
}

/**
 * A SuiteCRM that keeps one account, and changes it as asked.
 *
 * @param  array<string, mixed>  $attributes
 * @param  array<class-string, mixed>  $responses
 */
function accountInSuiteCrm(array &$attributes, array $responses = []): MockClient
{
    return fakeSuiteCrm([
        GetRecordRequest::class => function () use (&$attributes): MockResponse {
            return recordResponse('Account', 'a-1', $attributes);
        },
        UpdateRecordRequest::class => function (PendingRequest $request) use (&$attributes): MockResponse {
            $attributes = [...$attributes, ...$request->getRequest()->values];

            return recordResponse('Account', 'a-1', $attributes);
        },
        CreateRecordRequest::class => function (PendingRequest $request) use (&$attributes): MockResponse {
            $attributes = $request->getRequest()->values;

            return recordResponse('Account', 'a-1', $attributes);
        },
        ListRecordsRequest::class => listResponse([recordData('Account', 'x', ['industry' => 'Media'])]),
        ...$responses,
    ]);
}

/**
 * A SuiteCRM that keeps one meeting, and answers as told when asked for a link.
 *
 * @param  array<string, mixed>  $attributes
 */
function meetingInSuiteCrm(array &$attributes, ?MockResponse $linked = null, ?MockResponse $participants = null): MockClient
{
    return fakeSuiteCrm([
        GetRecordRequest::class => function (PendingRequest $request) use (&$attributes): MockResponse {
            return $request->getRequest()->module === 'Meetings' ? recordResponse('Meeting', 'm-1', $attributes) : recordResponse('Contact', 'p-1', ['name' => 'Léa']);
        },
        CreateRecordRequest::class => function (PendingRequest $request) use (&$attributes): MockResponse {
            $attributes = $request->getRequest()->values;

            return recordResponse('Meeting', 'm-1', $attributes);
        },
        LinkRecordsRequest::class => $linked ?? MockResponse::make(['meta' => ['message' => 'ok']]),
        GetRelatedRecordsRequest::class => $participants ?? listResponse([]),
        ListRecordsRequest::class => listResponse([]),
    ]);
}

it('hides the writing tools unless the deployment allows them', function (): void {
    config(['suitecrm.writes_enabled' => false]);
    $crm = fakeSuiteCrm();
    $server = SuiteCrmServer::actingAs(User::factory()->create(), 'api');

    foreach ([CreateRecordTool::class, UpdateRecordTool::class, LinkRecordsTool::class, LogCallTool::class, CreateMeetingTool::class, CreateTaskTool::class, CreateNoteTool::class] as $tool) {
        $server->tool($tool, ['module' => 'Accounts'])->assertNotRegistered();
    }

    $crm->assertNothingSent();
});

it('shows a preview and writes nothing', function (): void {
    $account = [];
    $crm = accountInSuiteCrm($account);
    $user = User::factory()->create(['suitecrm_user_id' => 'crm-user-1']);

    callTool(CreateRecordTool::class, ['module' => 'Accounts', 'fields' => ['name' => "L'Été & <b>", 'industry' => 'Bidon']], $user)->assertOk()
        ->assertStructuredContentPath('status', 'preview')
        ->assertStructuredContentPath('changes.0', ['field' => 'name', 'after' => "L'Été & <b>"])
        ->assertStructuredContentPath('changes.2', ['field' => 'assigned_user_id', 'after' => 'crm-user-1'])
        ->assertStructuredContentCount(1, 'warnings')
        ->assertSee('Valeur jamais vue');

    expect(sentCount($crm, WriteRequest::class))->toBe(0);
});

it('writes once confirmed, and only once', function (): void {
    $account = [];
    $crm = accountInSuiteCrm($account);
    $user = User::factory()->create();
    $arguments = ['module' => 'Accounts', 'fields' => ['name' => 'Atelier', 'industry' => 'Media']];
    $confirmed = [...$arguments, 'confirmation_token' => previewToken(CreateRecordTool::class, $arguments, $user)];

    callTool(CreateRecordTool::class, $confirmed, $user)->assertOk()
        ->assertStructuredContentPath('status', 'written')
        ->assertStructuredContentPath('id', 'a-1')
        ->assertStructuredContentPath('verified', true)
        ->assertStructuredContentPath('not_kept', []);
    callTool(CreateRecordTool::class, $confirmed, $user)->assertHasErrors(['déjà utilisé']);

    expect(sentCount($crm, CreateRecordRequest::class))->toBe(1);
});

it('refuses a token that is too old, of someone else, or for another content', function (): void {
    $account = [];
    $crm = accountInSuiteCrm($account);
    $user = User::factory()->create();
    $arguments = ['module' => 'Accounts', 'fields' => ['name' => 'Atelier']];
    $token = fn (): string => previewToken(CreateRecordTool::class, $arguments, $user);

    callTool(CreateRecordTool::class, [...$arguments, 'confirmation_token' => 'made-up'], $user)->assertHasErrors(['inconnu']);
    callTool(CreateRecordTool::class, [...$arguments, 'confirmation_token' => $token()], User::factory()->create())->assertHasErrors(['inconnu']);
    callTool(CreateRecordTool::class, ['module' => 'Accounts', 'fields' => ['name' => 'Autre'], 'confirmation_token' => $token()], $user)
        ->assertHasErrors(['pas celui de l’aperçu']);
    callTool(CreateTaskTool::class, ['subject' => 'Atelier', 'confirmation_token' => $token()], $user)->assertHasErrors(['pas celui de l’aperçu']);

    $old = $token();
    $this->travel(11)->minutes();
    callTool(CreateRecordTool::class, [...$arguments, 'confirmation_token' => $old], $user)->assertHasErrors(['expiré']);

    expect(sentCount($crm, WriteRequest::class))->toBe(0);
});

it('shows before and after, and sends the real changes only', function (): void {
    $account = ['name' => 'L&#039;Atelier', 'industry' => 'Media', 'phone_office' => '01', 'date_modified' => '2026-07-01T10:30:00+01:00'];
    $crm = accountInSuiteCrm($account);
    $user = User::factory()->create();
    $arguments = ['module' => 'Accounts', 'id' => 'a-1', 'fields' => ['name' => "L'Atelier", 'phone_office' => '02']];

    callTool(UpdateRecordTool::class, $arguments, $user)
        ->assertStructuredContentPath('changes', [['field' => 'phone_office', 'before' => '01', 'after' => '02']]);
    callTool(UpdateRecordTool::class, [...$arguments, 'confirmation_token' => previewToken(UpdateRecordTool::class, $arguments, $user)], $user)
        ->assertOk()->assertStructuredContentPath('status', 'written');

    $crm->assertSent(fn ($request): bool => $request instanceof UpdateRecordRequest && $request->values === ['phone_office' => '02']);
    callTool(UpdateRecordTool::class, $arguments, $user)->assertHasErrors(['rien à modifier']);
});

it('adds to the end of a long text without losing what it holds', function (): void {
    $account = ['name' => 'Atelier', 'description' => str_repeat('a', 9000).' l&#039;ancien'];
    $crm = accountInSuiteCrm($account);
    $user = User::factory()->create();
    $arguments = ['module' => 'Accounts', 'id' => 'a-1', 'append' => ['description' => "L'ajout"]];

    callTool(UpdateRecordTool::class, $arguments, $user)->assertStructuredContentPath('warnings', []);
    callTool(UpdateRecordTool::class, [...$arguments, 'confirmation_token' => previewToken(UpdateRecordTool::class, $arguments, $user)], $user)->assertOk();

    $crm->assertSent(fn ($request): bool => $request instanceof UpdateRecordRequest
        && $request->values === ['description' => str_repeat('a', 9000)." l'ancien\nL'ajout"]);
});

it('warns before a long text is replaced', function (string $before, string $after, int $warnings): void {
    $account = ['name' => 'Atelier', 'description' => $before];
    accountInSuiteCrm($account);

    callTool(UpdateRecordTool::class, ['module' => 'Accounts', 'id' => 'a-1', 'fields' => ['description' => $after]])
        ->assertOk()->assertStructuredContentCount($warnings, 'warnings');
})->with([
    'long, replaced' => [str_repeat('a', 1001), 'court', 1],
    'long, only the beginning kept' => [str_repeat('a', 1001).'fin', str_repeat('a', 1000).'…', 1],
    'long, kept whole' => [str_repeat('a', 1001), str_repeat('a', 1001).' suite', 0],
    'short' => ['ancien', 'nouveau', 0],
]);

it('refuses to add to the end of a field that is not a long text', function (array $arguments): void {
    $account = ['name' => 'Atelier'];
    accountInSuiteCrm($account);

    callTool(UpdateRecordTool::class, ['module' => 'Accounts', 'id' => 'a-1', ...$arguments])->assertHasErrors(['Impossible d’ajouter']);
})->with([
    'short field' => [['append' => ['name' => 'x']]],
    'given twice' => [['append' => ['description' => 'x'], 'fields' => ['description' => 'y']]],
    'empty' => [['append' => ['description' => ' ']]],
    'not a text' => [['append' => ['description' => ['x']]]],
]);

it('refuses to write over a record changed since the preview', function (): void {
    $account = ['name' => 'Atelier', 'phone_office' => '01', 'date_modified' => '2026-07-01T10:30:00+01:00'];
    $crm = accountInSuiteCrm($account);
    $user = User::factory()->create();
    $arguments = ['module' => 'Accounts', 'id' => 'a-1', 'fields' => ['phone_office' => '02']];
    $token = previewToken(UpdateRecordTool::class, $arguments, $user);

    // Within the same minute: SuiteCRM's date says nothing.
    $account['name'] = 'Atelier du Port';

    callTool(UpdateRecordTool::class, [...$arguments, 'confirmation_token' => $token], $user)->assertHasErrors(['La fiche a changé']);
    expect(sentCount($crm, WriteRequest::class))->toBe(0);
});

it('tells which values SuiteCRM did not keep', function (): void {
    $account = [];
    accountInSuiteCrm($account, [CreateRecordRequest::class => function () use (&$account): MockResponse {
        $account = ['name' => 'Atelier', 'description' => 'sans script'];

        return recordResponse('Account', 'a-1', $account);
    }]);
    $user = User::factory()->create(['suitecrm_user_id' => '']);
    $arguments = ['module' => 'Accounts', 'fields' => ['name' => 'Atelier', 'description' => 'sans <script>x</script>script']];

    callTool(CreateRecordTool::class, [...$arguments, 'confirmation_token' => previewToken(CreateRecordTool::class, $arguments, $user)], $user)
        ->assertOk()->assertStructuredContentPath('not_kept', [['field' => 'description', 'value' => 'sans script']]);
});

it('says the record is written even if it cannot be read again', function (): void {
    $account = [];
    accountInSuiteCrm($account, [GetRecordRequest::class => apiError('[SuiteCRM] [AccessDeniedException] ')]);
    $user = User::factory()->create();
    $arguments = ['module' => 'Accounts', 'fields' => ['name' => 'Atelier', 'assigned_user_id' => 'someone-else']];

    callTool(CreateRecordTool::class, $arguments, $user)->assertSee('attribuée à une autre personne');
    callTool(CreateRecordTool::class, [...$arguments, 'confirmation_token' => previewToken(CreateRecordTool::class, $arguments, $user)], $user)
        ->assertOk()->assertStructuredContentPath('verified', false);
});

it('asks to check when SuiteCRM does not answer a writing', function (): void {
    $account = [];
    $crm = accountInSuiteCrm($account, [CreateRecordRequest::class => MockResponse::make('', 504)]);
    $user = User::factory()->create();
    $arguments = ['module' => 'Accounts', 'fields' => ['name' => 'Atelier']];

    callTool(CreateRecordTool::class, [...$arguments, 'confirmation_token' => previewToken(CreateRecordTool::class, $arguments, $user)], $user)
        ->assertHasErrors(['a peut-être eu lieu']);
    expect(sentCount($crm, CreateRecordRequest::class))->toBe(1);
});

it('refuses the fields that may not be written', function (array $fields, string $message): void {
    $account = [];
    $crm = accountInSuiteCrm($account);

    callTool(CreateRecordTool::class, ['module' => 'Accounts', 'fields' => ['name' => 'Atelier', ...$fields]])->assertHasErrors([$message]);

    expect(sentCount($crm, WriteRequest::class))->toBe(0);
})->with([
    'identifier' => [['id' => 'x'], 'tenu par SuiteCRM'],
    'deletion' => [['deleted' => '1'], 'tenu par SuiteCRM'],
    'creation date' => [['date_entered' => '2020-01-01'], 'tenu par SuiteCRM'],
    'author' => [['created_by' => '1'], 'tenu par SuiteCRM'],
    'last author' => [['modified_user_id' => '1'], 'tenu par SuiteCRM'],
    'password' => [['portal_password_c' => 'x'], 'Champ inconnu'],
    'unknown' => [['nope' => 'x'], 'Champ inconnu'],
    'attached file' => [['filecontents' => 'x'], 'Champ inconnu'],
    'displayed only' => [['assigned_user_name' => 'x'], 'ne peut pas être écrit'],
    'link' => [['contacts' => 'x'], 'Champ inconnu'],
    'too long' => [['phone_office' => str_repeat('1', 101)], 'Texte trop long'],
    'bad address' => [['email1' => 'nope'], 'Valeur non valable'],
    'emptied name' => [['name' => ''], 'obligatoire'],
]);

it('names the required fields that are missing', function (): void {
    fakeSuiteCrm();

    callTool(CreateRecordTool::class, ['module' => 'Opportunities', 'fields' => ['name' => 'Refonte']])
        ->assertHasErrors(['amount, sales_stage, date_closed']);
});

it('refuses to write in a module or for a parent that is not allowed', function (): void {
    $crm = fakeSuiteCrm();

    callTool(CreateRecordTool::class, ['module' => 'Users', 'fields' => ['name' => 'x']])->assertHasErrors(['Module refusé']);
    callTool(CreateRecordTool::class, ['module' => 'Cases', 'fields' => ['name' => 'x']])->assertHasErrors(['SuiteCRM refuse']);
    callTool(CreateRecordTool::class, ['module' => 'Notes', 'fields' => ['name' => 'x', 'parent_type' => 'Users', 'parent_id' => '1']])
        ->assertHasErrors(['Module refusé']);
    callTool(CreateRecordTool::class, ['module' => 'Notes', 'fields' => ['name' => 'x', 'parent_id' => '1', 'parent_type' => '']])
        ->assertHasErrors(['parent_type']);
    callTool(CreateNoteTool::class, ['subject' => 'x', 'text' => 'y', 'related_module' => 'Users', 'related_id' => '1'])->assertHasErrors(['Module refusé']);

    expect(sentCount($crm, WriteRequest::class))->toBe(0);
});

it('refuses to tie a record to one the person may not read', function (): void {
    fakeSuiteCrm([GetRecordRequest::class => apiError('[SuiteCRM] [AccessDeniedException] ')]);

    callTool(CreateNoteTool::class, ['subject' => 'x', 'text' => 'y', 'related_module' => 'Accounts', 'related_id' => 'hidden'])
        ->assertHasErrors(['SuiteCRM refuse']);
});

it('logs a call and ties it to the person called', function (): void {
    $call = [];
    $crm = fakeSuiteCrm([
        GetRecordRequest::class => function (PendingRequest $request) use (&$call): MockResponse {
            return $request->getRequest()->module === 'Calls' ? recordResponse('Call', 'c-1', $call) : recordResponse('Contact', 'p-1', ['name' => 'Léa']);
        },
        CreateRecordRequest::class => function (PendingRequest $request) use (&$call): MockResponse {
            $call = $request->getRequest()->values;

            return recordResponse('Call', 'c-1', $call);
        },
        LinkRecordsRequest::class => MockResponse::make(['meta' => ['message' => 'ok']]),
        GetRelatedRecordsRequest::class => listResponse([]),
        ListRecordsRequest::class => listResponse([]),
    ]);
    $user = User::factory()->create();
    $arguments = [
        'subject' => 'Point', 'started_at' => '2026-07-01T10:30:00+02:00', 'duration_minutes' => 75, 'direction' => 'Inbound',
        'related_module' => 'Contacts', 'related_id' => 'p-1',
    ];

    callTool(LogCallTool::class, $arguments, $user)
        ->assertStructuredContentPath('link_to.0.name', 'Léa')->assertStructuredContentPath('warnings', []);
    callTool(LogCallTool::class, [...$arguments, 'confirmation_token' => previewToken(LogCallTool::class, $arguments, $user)], $user)
        ->assertOk()->assertStructuredContentPath('links', ['contacts'])->assertStructuredContentPath('not_kept', []);

    expect($call)->toMatchArray([
        'date_start' => '2026-07-01 08:30:00', 'duration_hours' => '1', 'duration_minutes' => '15', 'status' => 'Held',
        'parent_type' => 'Contacts', 'parent_id' => 'p-1',
    ]);
    $crm->assertSent(fn ($request): bool => $request instanceof LinkRecordsRequest
        && $request->link === 'contacts' && $request->relatedModule === 'Contacts' && $request->relatedId === 'p-1');
    $crm->assertSent(fn ($request): bool => $request instanceof LinkRecordsRequest
        && $request->link === 'users' && $request->relatedId === $user->suitecrm_user_id);
});

it('creates a meeting the person takes part in', function (): void {
    $meeting = [];
    $crm = meetingInSuiteCrm($meeting);
    $user = User::factory()->create(['suitecrm_user_id' => 'crm-user-1']);
    $arguments = [
        'subject' => 'Rendez-vous', 'starts_at' => '2027-02-14T16:00:00+01:00', 'description' => 'Nouveau prospect',
        'related_module' => 'Contacts', 'related_id' => 'p-1',
    ];

    $token = previewToken(CreateMeetingTool::class, $arguments, $user);
    expect(sentCount($crm, WriteRequest::class))->toBe(0);
    callTool(CreateMeetingTool::class, [...$arguments, 'confirmation_token' => $token], $user)->assertOk()
        ->assertStructuredContentPath('links', ['contacts'])->assertStructuredContentPath('in_calendar', true);

    expect($meeting)->toMatchArray([
        'date_start' => '2027-02-14 15:00:00', 'duration_hours' => '1', 'duration_minutes' => '0', 'status' => 'Planned',
        'description' => 'Nouveau prospect', 'parent_type' => 'Contacts', 'parent_id' => 'p-1', 'assigned_user_id' => 'crm-user-1',
    ]);
    $crm->assertSent(fn ($request): bool => $request instanceof LinkRecordsRequest
        && [$request->link, $request->relatedModule, $request->relatedId] === ['users', 'Users', 'crm-user-1']);
});

it('says the calendar will not show the meeting when SuiteCRM refuses the participant', function (): void {
    $meeting = [];
    meetingInSuiteCrm($meeting, apiError('[SuiteCRM] [AccessDeniedException] '));
    $user = User::factory()->create(['suitecrm_user_id' => 'crm-user-1']);
    $arguments = ['subject' => 'Rendez-vous', 'starts_at' => '2027-02-14T16:00:00+01:00'];

    callTool(CreateMeetingTool::class, [...$arguments, 'confirmation_token' => previewToken(CreateMeetingTool::class, $arguments, $user)], $user)
        ->assertOk()
        ->assertStructuredContentPath('status', 'written')
        ->assertStructuredContentPath('in_calendar', false)
        ->assertSee('n’apparaîtra pas dans le calendrier');
});

it('leaves the participants alone when SuiteCRM has already added the person', function (): void {
    $meeting = [];
    $crm = meetingInSuiteCrm($meeting, participants: listResponse([recordData('User', 'crm-user-1', ['user_name' => 'PRIVATE'])]));
    $user = User::factory()->create(['suitecrm_user_id' => 'crm-user-1']);
    $arguments = ['subject' => 'Rendez-vous', 'starts_at' => '2027-02-14T16:00:00+01:00'];

    callTool(CreateMeetingTool::class, [...$arguments, 'confirmation_token' => previewToken(CreateMeetingTool::class, $arguments, $user)], $user)
        ->assertOk()->assertStructuredContentPath('in_calendar', true)->assertDontSee('PRIVATE');

    expect(sentCount($crm, LinkRecordsRequest::class))->toBe(0);
});

it('never makes someone else take part', function (): void {
    $meeting = [];
    $crm = meetingInSuiteCrm($meeting);
    $user = User::factory()->create(['suitecrm_user_id' => 'crm-user-1']);
    $arguments = ['module' => 'Meetings', 'fields' => [
        'name' => 'Rendez-vous', 'date_start' => '2027-02-14T16:00:00+01:00', 'duration_hours' => 1, 'assigned_user_id' => 'someone-else',
    ]];

    callTool(CreateRecordTool::class, [...$arguments, 'confirmation_token' => previewToken(CreateRecordTool::class, $arguments, $user)], $user)->assertOk();
    callTool(LinkRecordsTool::class, ['module' => 'Meetings', 'id' => 'm-1', 'link' => 'users', 'related_module' => 'Users', 'related_id' => 'crm-user-1'], $user)
        ->assertHasErrors(['Module refusé']);

    expect(sentCount($crm, LinkRecordsRequest::class))->toBe(0);
});

it('creates tasks and notes shown on the contact’s record', function (string $tool, array $arguments, array $expected): void {
    $crm = fakeSuiteCrm([
        GetRecordRequest::class => recordResponse('Contact', 'p-1', ['name' => 'Léa']),
        CreateRecordRequest::class => recordResponse('Task', 't-1'),
    ]);
    $user = User::factory()->create();
    $arguments = [...$arguments, 'related_module' => 'Contacts', 'related_id' => 'p-1'];

    callTool($tool, [...$arguments, 'confirmation_token' => previewToken($tool, $arguments, $user)], $user)->assertOk();

    $crm->assertSent(fn ($request): bool => $request instanceof CreateRecordRequest
        && array_intersect_assoc([...$expected, 'contact_id' => 'p-1', 'parent_type' => 'Contacts'], $request->values) === [...$expected, 'contact_id' => 'p-1', 'parent_type' => 'Contacts']);
})->with([
    'task' => [CreateTaskTool::class, ['subject' => 'Relancer', 'due_at' => '2026-07-01T18:00:00+02:00'], ['date_due' => '2026-07-01 16:00:00', 'status' => 'Not Started', 'priority' => 'Medium']],
    'note' => [CreateNoteTool::class, ['subject' => 'Compte rendu', 'text' => 'Texte'], ['name' => 'Compte rendu', 'description' => 'Texte']],
]);

it('links two records, checking where the link leads', function (): void {
    $crm = fakeSuiteCrm([
        GetRecordRequest::class => fn (PendingRequest $request): MockResponse => $request->getRequest()->module === 'Accounts'
            ? MockResponse::make(['data' => [...recordData('Account', 'a-1', ['name' => 'Atelier']), 'relationships' => [
                'Contacts' => ['links' => ['related' => 'V8/module/Accounts/a-1/relationships/contacts']],
            ]]])
            : recordResponse('Contact', 'p-1', ['name' => 'Léa']),
        GetRelatedRecordsRequest::class => listResponse([]),
        LinkRecordsRequest::class => MockResponse::make(['meta' => ['message' => 'ok']]),
    ]);
    $user = User::factory()->create();
    $link = fn (string $link, string $module): array => ['module' => 'Accounts', 'id' => 'a-1', 'link' => $link, 'related_module' => $module, 'related_id' => 'p-1'];

    callTool(LinkRecordsTool::class, $link('contacts', 'Leads'), $user)->assertHasErrors(['ne mène pas']);
    callTool(LinkRecordsTool::class, $link('opportunities', 'Contacts'), $user)->assertHasErrors(['ne mène pas']);
    callTool(LinkRecordsTool::class, $link('SecurityGroups', 'Contacts'), $user)->assertHasErrors(['Lien refusé']);

    $arguments = $link('contacts', 'Contacts');
    callTool(LinkRecordsTool::class, [...$arguments, 'confirmation_token' => previewToken(LinkRecordsTool::class, $arguments, $user)], $user)
        ->assertOk()->assertStructuredContentPath('links', ['contacts']);
    expect(sentCount($crm, LinkRecordsRequest::class))->toBe(1);
});

it('logs a writing without its values nor its token', function (): void {
    $account = [];
    accountInSuiteCrm($account);
    $user = User::factory()->create();
    $logs = recordLogs();
    $arguments = ['module' => 'Accounts', 'fields' => ['name' => 'FIELD-VALUE']];
    $token = previewToken(CreateRecordTool::class, $arguments, $user);

    callTool(CreateRecordTool::class, [...$arguments, 'confirmation_token' => $token], $user)->assertOk();

    expect(implode("\n", (array) $logs))->toContain('"result":"preview"', '"result":"written"', '"record":"a-1"')
        ->not->toContain('FIELD-VALUE')->not->toContain($token);
});

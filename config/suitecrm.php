<?php

return [

    /*
     * Folder of the data volume: the SQLite database and Passport's keys.
     */
    'data_path' => env('DATA_PATH', storage_path()),

    /*
     * The one SuiteCRM instance served here. "url" is the public address, opened
     * by the browser; "internal_url" the one used between servers, when it is
     * another one (local: *.dev.localhost is the container itself).
     */
    'url' => env('SUITECRM_URL', ''),
    'internal_url' => env('SUITECRM_INTERNAL_URL', ''),

    /*
     * OAuth client created in SuiteCRM's administration.
     */
    'client_id' => env('SUITECRM_CLIENT_ID', ''),
    'client_secret' => env('SUITECRM_CLIENT_SECRET', ''),

    /*
     * Registers the tools that create and change records.
     */
    'writes_enabled' => (bool) env('SUITECRM_WRITES_ENABLED', false),

    /*
     * Delays of the calls, in seconds.
     */
    'connect_timeout' => (int) env('SUITECRM_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('SUITECRM_TIMEOUT', 20),

    /*
     * Modules and fields of a person: kept this long, in seconds. They depend
     * on the person's rights: a change of role shows after that delay.
     */
    'metadata_ttl' => (int) env('SUITECRM_METADATA_TTL', 300),

    /*
     * What a tool returns at most.
     */
    'page_size' => 20,
    'max_page_size' => 50,
    'max_text_length' => 1000,
    'max_text_length_single' => 8000,

    /*
     * Modules refused to everyone, administrators included, by every tool and
     * through every link: people, rights, secrets and settings.
     */
    'denied_modules' => [
        // People, roles and security groups.
        'Users', 'Employees', 'Groups', 'Roles', 'ACL', 'ACLRoles', 'ACLActions', 'ACLFields',
        'SecurityGroups', 'UserPreferences',
        // OAuth clients and tokens, accounts of other services.
        'OAuth2Clients', 'OAuth2Tokens', 'OAuth2AuthCodes', 'OAuthKeys', 'OAuthTokens',
        'ExternalOAuthConnection', 'ExternalOAuthProvider', 'EAPM', 'Connectors', 'CalendarAccount',
        // E-mail accounts, and addresses outside of the records that hold them.
        'EmailAddresses', 'InboundEmail', 'OutboundEmailAccounts', 'OutboundEmail', 'EmailMan',
        // Scheduler, background processes and workflows.
        'Schedulers', 'SchedulersJobs', 'Processes', 'AsyncTaskItems', 'ManualMigrationTasks',
        'AOW_WorkFlow', 'AOW_Actions', 'AOW_Conditions', 'AOW_Processed',
        // Settings and technical tables.
        'Administration', 'Configurator', 'Studio', 'ModuleBuilder', 'UpgradeWizard', 'Import',
        'Dropdown', 'Dynamic', 'DynamicFields', 'EditCustomFields', 'FieldsMetaData', 'LabelEditor',
        'CustomFields', 'Relationships', 'Currencies', 'Audit', 'Trackers', 'Versions', 'SavedSearch',
        'MergeRecords',
    ],

    /*
     * Modules refused on this deployment only, on top of those above.
     */
    'extra_denied_modules' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('SUITECRM_DENIED_MODULES', '')),
    ))),

    /*
     * Fields returned in a list when none is asked for: those of these names
     * the module has.
     */
    'summary_fields' => [
        'name', 'title', 'account_name', 'status', 'sales_stage', 'amount', 'date_closed', 'priority',
        'date_start', 'date_due', 'parent_type', 'parent_id', 'parent_name', 'industry', 'phone_office',
        'phone_work', 'phone_mobile', 'email1', 'billing_address_city', 'primary_address_city',
        'assigned_user_name', 'date_modified',
    ],

    /*
     * SuiteCRM names a record's type after its object (Account), not after its
     * module (Accounts). Those that are not the module's name less its final s.
     */
    'object_modules' => [
        'Opportunity' => 'Opportunities',
        'CampaignTracker' => 'CampaignTrackers',
        'Reminder_Invitee' => 'Reminders_Invitees',
        'Currency' => 'Currencies',
        'EmailTemplate' => 'EmailTemplates',
    ],

];

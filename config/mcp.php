<?php

$redirectOrigins = array_values(array_filter(array_map(
    trim(...),
    explode(',', (string) env('MCP_REDIRECT_ORIGINS', 'https://claude.ai,https://claude.com,http://localhost,http://127.0.0.1')),
)));

return [

    /*
     * Where an OAuth client (Claude) may ask to send people back after they
     * sign in. Never "*": anyone could then receive someone's access.
     * http://localhost and http://127.0.0.1 accept any port (Claude Code, the
     * MCP inspector).
     */
    'redirect_domains' => array_values(array_diff($redirectOrigins, ['*'])),

    /*
     * Private schemes of desktop clients (cursor://…): none.
     */
    'custom_schemes' => [],

    /*
     * Issuer announced by the OAuth metadata: this application.
     */
    'authorization_server' => env('APP_URL'),

    /*
     * Requests per minute: to /mcp for each person, to /oauth/register for
     * each IP address.
     */
    'rate_limit' => (int) env('MCP_RATE_LIMIT', 120),
    'register_rate_limit' => (int) env('MCP_REGISTER_RATE_LIMIT', 10),

];

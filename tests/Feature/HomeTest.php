<?php

it('answers on the health route', function (): void {
    $this->get('/up')->assertOk();
});

it('shows the MCP address on the home page', function (): void {
    $this->get('/')->assertOk()->assertSee('https://suite-mcp.test/mcp');
});

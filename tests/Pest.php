<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * Feature tests: the Laravel application (HTTP, MCP tools, database on
 * in-memory SQLite), reset before each test. SuiteCRM is always simulated.
 * Unit tests: plain PHP, no application.
 */
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

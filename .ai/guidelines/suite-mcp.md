# Suite MCP conventions

- One deployment serves one SuiteCRM. Settings are in `.env` only: no admin page.
- Two OAuth exchanges, never mixed: Claude gets a Passport token of this app; this app
  holds each person's SuiteCRM tokens (encrypted columns of `users`). No token is ever
  returned, logged, or passed from one side to the other.
- Visible text (pages, tool results, errors) is French and lives in `lang/fr/*.php`. Tool
  names, titles and descriptions, code, identifiers and comments are in English.
- One operation = one action class in `app/Actions/<Domain>/`, with a single public
  `handle()` method. A tool (`app/Mcp/Tools/`) stays thin: schema, validation, call the
  action, return an array. It extends `SuiteCrmTool`, which times, logs and turns
  exceptions into short messages.
- SuiteCRM is called through Saloon only (`app/Http/Integrations/SuiteCrm/`), by
  `SuiteCrmClient`, never by a raw HTTP call. Reads may be retried, writes never.
- Every module name goes through `ModuleCatalog::module()`: it refuses the modules of
  `config/suitecrm.php` and those the person cannot see. Every field name is checked
  against the module's fields before it is sent.
- Never return a total or a number of pages: SuiteCRM counts records the person cannot see.
- Logs hold: person's id, tool, module, record id, duration, result. Never a field value, a
  filter, a token or the body of a SuiteCRM answer. Exceptions carry no such value either.
- No delete, no unlink, no bulk write. A write needs a preview, then its one-time token.
- Every Compose service has an explicit `container_name`, built on `APP_SLUG`.

## Commands run in Docker

- Nothing runs on the host but Docker, Git and make: no PHP or Composer there. Use the make
  commands (`make` lists them), or run a command in the app container:
  `docker compose -f compose.yaml -f compose.local.yaml exec app php artisan …` (same for
  `composer`, `vendor/bin/pest`). `make app@artisan ARGS="route:list"` is the short form.
- `vendor/` lives in a Docker volume, not in the project folder: read package sources inside
  the container.
- There is no front-end build: Blade pages and one static file, `public/css/app.css`.
- Before a pull request: `make quality@lint`, `make quality@stan`, `make test@unit`,
  `make security@deps`.

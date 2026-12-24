---
name: mcp-tools
description: "Use when adding or changing an MCP tool of suite-mcp (app/Mcp/Tools): where the code goes, the security rules every tool must respect, and the tests to write."
---

# Adding an MCP tool

1. **Action** `app/Actions/<Domain>/<Verb><Noun>.php`: `final readonly class`, one public
   `handle(User $user, …)` returning a plain array or a data object. It calls SuiteCRM
   through `SuiteCrmClient` and throws a `ToolException` (message from
   `lang/fr/suitecrm.php`) when it refuses.
2. **Tool** `app/Mcp/Tools/<Noun>Tool.php`, extending `SuiteCrmTool`:
   - `$name` starts with `suitecrm-`; the description tells the model when to use it, and
     which tool gives the names it needs;
   - `schema()` describes every argument, `rules()` validates them again;
   - `outputSchema()` describes the answer; `answer()` returns it as an array;
   - annotations: `#[IsReadOnly]` for a read; for a write `#[IsDestructive]` (update) or
     `#[IsDestructive(false)]` (create, link), and `#[IsIdempotent]` only if true.
3. **A write** extends `WriteTool`: registered only if `SUITECRM_WRITES_ENABLED=true`. The
   first call returns a preview and a `confirmation_token`, the second one writes.
4. Add the class to `SuiteCrmServer::$tools` and a section to `docs/outils.md`.

## Rules that are never bent

- `ModuleCatalog::module()` for every module name, including the module a link leads to and
  the one named by `parent_type`.
- Field names checked with `ModuleFields`: unknown, hidden or protected fields are refused.
- A search on an e-mail address reads each record again before returning it: that path of
  the API ignores the "owner" and "group" restrictions. It is triggered by the text
  `email1` or `email2` anywhere in a filter, value included.
- Records go out through `RecordPresenter`: long texts cut, HTML entities decoded, times in UTC.
- No total, no page count: `has_more` only.
- Nothing from the CRM in an exception message or a log.

## Tests

`tests/Feature/Tools/<Tool>Test.php`, with `SuiteCrmServer::actingAs($user)->tool(…)` and the
helpers of `tests/Helpers.php` (`fakeSuiteCrm()`). At least: the normal answer, a refused
module, an unknown field, a refusal by SuiteCRM, and what is sent to SuiteCRM.

# Changelog

All notable changes to SubtaskGenerator will be documented here.

## 1.4.1 — 2026-12-11

- The settings sidebar marks Subtask Generator as the current page.
- Clearer headings on the settings page.

## 1.4.0 — 2026-11-30

### Changed

- The admin settings page uses Harbor 2.3.0's settings kit when available and works with Kanboard's standard controls without Harbor.
- The Generate subtasks modal uses external styles, with its script and stylesheet loaded only on task sidebar and generator routes.

## [1.3.0] — 2026-11-30

### Changed

- Generating subtasks is attributed for Purser: each AI call carries the **Generate subtasks** feature, the task and its project. Requires AI Connector 1.7.0 (was 1.4.0); 1.4–1.6 still works, without Purser attribution.

## [1.2.0] - 2026-11-27

### Fixed

- The prompt edited in the Generate-subtasks modal is now used (it was ignored, and the task-derived default sent instead).

### Changed

- Generating subtasks uses AI Connector's model routing: the model comes from the admin's routing for **Generate subtasks**, the project's setting, or the picker when the project lets members switch. The modal shows AI Connector's shared **AI model** picker instead of its own provider dropdown.
- Requires AI Connector 1.4.0 (was 1.3.0).

## [1.1.4] — 2026-11-25

### Security

- Generating subtasks now counts against AI Connector's AI limits: each AI request first passes its per-person hourly quota and longest-request cap, and a request past either is refused with the reason, before it reaches the provider.
- Requires AI Connector 1.3.0, which provides those limits.

## [1.1.3] — 2026-11-25

### Changed

- The settings controller is now `SubtaskGeneratorSettingsController`. Kanboard keys access rules by short
  controller name, so another plugin's rule for a `SettingsController` would have governed this one too.
- Requires AI Connector 1.2.1, which renamed its settings controller the same way; the "Open AI Connector
  settings" link uses the new name.
- The renamed controller registers its own admin-only access rule, so its settings stay admins-only at the
  access-map level, not only inside each action.

## [1.1.2] — unreleased

### Changed

- `requires` AiConnector 1.1.4 or later (was 1.0.0).

## [1.1.1] — 2026-08-29

### Fixed

- **Pretty-URL routes fell back to the Dashboard.** The `addRoute()` calls used
  the colon `'SubtaskGenerator:GeneratorController'` form with no separate plugin
  argument. Core `Router::sanitize()` rejects a colon in the controller name
  (it fails `/^[a-zA-Z_0-9]+$/`), so hitting `subtask-generator/show`,
  `/generate`, `/create`, `/settings`, or `/save` directly routed to
  `DashboardController` instead of the plugin. Switched all five routes to the
  4-arg form `addRoute($path, $controller, $action, 'SubtaskGenerator')`. The
  colon form is only valid for template/hook strings, never for `addRoute()`'s
  controller argument. (The in-app modal/settings links were unaffected — they
  degraded to the query-string URL form, which dispatches correctly.)

## [1.1.0] — 2026-07-10

### Changed (breaking)
- **Provider configuration moved to the new AiConnector plugin.** SubtaskGenerator no longer bundles php-agents or stores provider/model/API-key settings; it now **requires** AiConnector (declared via `requires` in `plugin.json`).
- Existing `sg_provider` / `sg_model` / `sg_api_key` settings are ignored — **reconfigure providers in Settings → AI Connector** (no automatic migration).

### Added
- **Point-of-use provider dropdown** in the Generate-subtasks modal, shown when ≥2 AiConnector profiles exist (with one profile the default is used silently).

## [1.0.1] — 2026-07-03

### Fixed

- **Settings page rendered unstyled (no theme/layout).** The template called
  `$this->token->getReusableCSRFToken()`, but `token` is not a registered
  template helper — the call threw mid-render and Kanboard flushed the partial
  output buffer, dropping the page out of its layout (no header, no theme CSS).
  The reusable CSRF token is now generated in the controller and passed in as
  `$sg_test_csrf`.
- **Test Connection + provider→model auto-fill now work.** Both were driven by
  inline `<script>` blocks, which Kanboard's CSP blocks. Moved into the external,
  CSP-safe `Assets/js/subtask-generator.js`; the test URL and i18n strings are
  passed via `data-*` attributes.

## [1.0.0] — 2026-07-02

### Added
- **Provider settings** (Settings → SubtaskGenerator): select Anthropic (default), OpenAI, or Grok
  (xAI); configure model + API key per provider; key is masked in the UI and never echoed back.
- **PHP 8.4 + provider gate**: AI features are enabled only when PHP >= 8.4, `vendor/autoload.php`
  is present, and a provider API key is resolvable (config DB or env var fallback).
- **Task-view modal**: "Generate subtasks" sidebar link opens a modal with an editable prompt
  textarea pre-filled from the task title and description.
- **Generate endpoint**: calls `ProviderInterface::structured()` with a JSON schema and normalises
  the result — trims titles, deduplicates (case-insensitive), clamps to `sg_max_subtasks`.
- **Create endpoint**: posts the user-selected/edited candidate titles; skips blanks; tolerates
  partial DB failures (one failed subtask does not abort the rest); flash notice reports counts.
- **Security hardening**: API key stored via `configModel`, never echoed in HTML, never logged;
  error_log records only `get_class($e) . ' code ' . $e->getCode()` (no message, no URL).
- **Graceful degradation**: provider unreachable / timeout / malformed / empty output → friendly
  modal error message, no 500, nothing created. Regenerate `.catch` also hides stale results.
- **Test suite** (79+ tests, zero network): provider factory per config, generate() normalization
  + all error paths, create() selection/blanks/permission/partial-failure (behavioral).
- **Docs**: README covering PHP 8.4 requirement, Anthropic/OpenAI/Grok config, API-key security
  note, usage walkthrough, and graceful-degradation behavior.

### Changed
- Version bumped from 0.1.0 → 1.0.0 (first stable release).
- `plugin.json` and `Plugin::getPluginVersion()` now agree on `1.0.0`.
- `kanboard_version` requirement set to `>=1.2.47`; `php_version` set to `>=8.4`.

## [0.1.0] — 2026-07-02

### Added
- Plugin skeleton: `Plugin.php`, `plugin.json`, `composer.json`.
- Vendored `carmelosantana/php-agents` (from path repo) with `symfony/http-client` deps.
  `psr/log` and `psr/container` are excluded from vendor (replaced) to avoid double-declaration
  with Kanboard core's copies.
- PHP 8.4 hard gate in `initialize()`: on PHP < 8.4 the plugin loads cleanly but logs a notice
  and skips AI feature wiring. Gate is testable via `isPhpCompatible(?int $versionId)`.
- `Test/PluginTest.php`: smoke tests for metadata, PHP gate, vendor presence, and provider class
  resolution (Anthropic, OpenAI Responses, OpenAI Compatible, xAI/Grok).

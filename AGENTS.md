# AGENTS.md

## Working Workflow

- Implement the requested change within its scope. Preserve unrelated staged, unstaged, and new files; do not perform unsolicited cleanup.
- Start with the affected paths and nearest `MODULE.md`, then trace the runtime owner, direct callers, and relevant contracts. Inspect persistence, UI assets, integrations, and install lifecycle only where the change reaches them. Prefer existing module/Core mechanisms over local fixes.
- Use targeted `rg` searches and bounded reads. Batch independent discovery and checks; keep dependent operations sequential. Reuse verified findings and passing checks while the relevant code and dependencies remain unchanged.
- Apply the sections below when their subject is affected. Do not turn a small change into a repository-wide audit, repeat unchanged checks, or create unrelated documentation.
- Before completion, review the intended diff, run applicable validation, and follow Deployment Guidance. Report the outcome and material unverified behavior concisely in the user's language.
- Keep instructions and examples in `AGENTS.md` and `MODULE.md` in English.
- Open and verify web pages in the Codex in-app browser by default. Control external browsers only when explicitly requested.

## Non-Negotiable Boundaries

- Never add or execute content/data migrations unless the user explicitly requests that migration. Changing storage, schema, installation, or behavior does not authorize copying, moving, transforming, backfilling, merging, or deleting existing record content.
- Models own domain rules and all runtime database access. Helpers orchestrate model APIs; actions validate requests/permissions and orchestrate operations; PHP view controllers prepare presentation data. Keep SQL and private database accessors out of actions, views, and helpers.
- Put reusable system behavior in `modules/Core` or an existing shared Vtiger/Core helper. New custom framework components belong under Core with `Core_...` names, not under Vtiger.
- Keep module PHP in `modules/<Module>/{actions,models,views,helpers,handlers,dashboards,uitypes}` and frontend assets in `layouts/d1/modules/<Module>/resources`.
- Keep membership licensing owned by Installer. Never add checks to global startup/login, `includes/main/WebUI.php`, Users save/deactivate/delete events, event handlers, or unrelated cron tasks. Do not recreate `Installer_UserLicense_Handler`. Follow Installer Licensing Ownership when touching licensing, installation, or system-update flows.
- Use standard `Exception`, not `AppException`. Do not introduce `try`, `catch`, or `finally` in application code or suppress/translate errors into generic responses. Let the central WebUI handler expose the original error; keep successful cleanup explicit or owned by the model lifecycle.

## Module Documentation

- Before changing a module/extension, read its nearest `MODULE.md`, including `modules/Settings/<Module>/MODULE.md` where applicable.
- Create or update each affected module's `MODULE.md` when verified reusable knowledge is learned or existing guidance becomes stale. Record concise ownership boundaries, invariants, data flows, integration points, and validation commands. Exclude task history, guesses, generated inventories, environment-specific state, credentials, and secrets.
- Maintain a plain-English customer-facing `USER_GUIDE.md` for functional module changes. Describe purpose, supported workflow, features/statuses, related-module actions, and useful tips. Update it when visible behavior or supported workflow changes; keep technical guidance in `MODULE.md`.
- For each functionally changed installable module, maintain customer-visible `CHANGELOG.md` bullets under `## <moduleVersion> - YYYY-MM-DD`, newest first. The first heading must match `$moduleVersion`; retain at least the latest three sections when verified history exists. Exclude implementation details, task history, and unverified claims.
- Documentation-only, comments-only, tests-only, and generated-map-only changes require no changelog entry or version bump.

## Versioning

- For runtime PHP, JavaScript, Smarty, CSS/LESS, install/schema, or database-behavior changes, bump the patch identifier in `version.php`. For rendered/cache-busted assets, also bump the application/display patch version used by `vresource_url()` (`$defalto_current_version`). No bump for documentation, comments, tests, generated maps, or analysis alone.
- An installable module's `public string $moduleVersion` in `modules/<Module>/<Module>.php` is its install/update version, persisted to `vtiger_tab.version`.
- Before changing a module version, verify the latest public release in canonical distribution metadata, such as the Installer public extension catalog; do not infer it from `HEAD` alone. Increment the final numeric component exactly once above the public release. Reuse that next version if already present in the working tree, index, or development branch; do not increment again until released. Consolidate accidental repeated unreleased increments.
- Preserve two- or three-component version formats; never cast to float or truncate. Compare with `version_compare()`. Align the exact version in the declaration, public catalog, optional manifest, and newest changelog heading.
- Module-owned PHP, assets, translations, install/schema behavior, and Settings code count as functional module changes. Independently bump every affected installable owner once; if a path has no root version, trace its installer owner rather than adding a version declaration.
- Shared Core/Vtiger changes do not require downstream module bumps unless those modules' owned runtime code/assets also change. Application/resource versioning remains separate.

## PHP, Database, and Installation

- Let `Vtiger_Loader` autoload `Module_Component_Type` classes (for example `Core_DateFilter_Helper` in `modules/Core/helpers/DateFilter.php`). Do not manually include them. Verify the mapping before removing legacy includes; standalone scripts may bootstrap before the autoloader exists.
- For new, copied, or renamed modules and new/touched overrides, compare signatures with actual parents/interfaces: visibility, staticness, types/defaults, references/variadics, and return types. Pay particular attention to controller lifecycle and header methods. Load the child with its real parent or a compatibility harness; `php -l` alone cannot establish inheritance compatibility.
- Use `Core_QueryGenerator_Model` in `modules/Core/models/QueryGenerator.php` for new application list/record queries and query-generator behavior changes. Extend its structured API for missing conditions, joins, grouping, or ordering. Do not parse/rewrite completed SQL or modify legacy `include/QueryGenerator/` implementations; port focused overrides and verify the runtime owner.
- Give each module-owned table a dedicated model named for its domain suffix, for example `TwoFactorAuthentication_BackupCode_Model` for `df_two_factor_backup_code`. Keep CRUD and atomic updates there; reuse existing owners for shared tables.
- Table-backed runtime models extend `Core_DatabaseData_Model`, declare protected `$table` and `$tableId`, and expose a typed domain accessor such as `getBackupCodeTable()` returning `$this->getTable($this->table, $this->tableId)`. This returns a configured clone with a connection; it does not initialize the original.
- Reuse the named accessor's returned object for ordinary `selectData()`, `insertData()`, `updateData()`, and `deleteData()`. Do not configure tables in constructors with `set('table', ...)`/`set('table_id', ...)` or call CRUD on unconfigured instances.
- Use custom SQL through `getDB()` only when shared CRUD cannot preserve required aggregate, join, upsert, or atomic-update semantics. Initialize the original instance with `retrieveDB()` first; configuring a clone is insufficient.
- External callers use domain operations such as `saveHistory()`, not raw table access. Audit inherited names/signatures (`save()`, `delete()`, `getId()`, `getName()`) before adding methods; use a specific name when the contract differs. Apply this pattern to new/refactored models without unrelated rewrites.
- Iterate result sets with `while ($row = $db->fetchByAssoc($result))` (or `$adb`), never new `fetch_array()` loops. Reserve `query_result()`/`query_result_rowdata()` for a single known row/value.
- Install/migration/schema queries belong to the owning install/database model. Cross-table reads belong to the model representing the primary result.
- Keep `installTables()` limited to schema, columns, keys, and constraints. No application/configuration seeding, data writes, or initialization flags there. Put default registration in a named later lifecycle method or an explicitly authorized migration; preserve administrator choices on updates/repeated registration.
- Use `Core_Install_Model` for field creation/deletion, related lists, filters, popup fields, and layout defaults. Use `blocksHeaderFields`, `blocksSummaryFields`, `blocksListFields`, and `blocksQuickCreateFields` instead of scattered field flags.
- Use `Core_DatabaseTable_Model` for schema column creation/rename/drop. Put settings/list links in the module's `getSettingLinks()` or existing Installer/Vtiger settings-link flow.

## Naming and Readability

- Extract hard-to-understand conditions into side-effect-free boolean methods on the model owning the data/domain rule, even for one use. Reuse equivalent methods first. Judge meaning rather than clause count; keep obvious conditions inline. Use `is`/`has` (or established boolean conventions) and a PHP `bool` return type.
- Preserve evaluation order, short-circuiting, null/default handling, lookup semantics, side effects, and lifecycle requirements when extracting conditions or using guard clauses. Never silently return instead of raising a required error.
- New reusable PHP/JavaScript methods use the established intent families:

| Intent | Naming |
| --- | --- |
| Value access/assignment without persistence | `get`, `set` |
| Boolean state / storage-backed existence | `is`, `has`; `exists` only for storage-backed checks where locally established (for example `invoiceExists`) |
| Queries and hydration | `get` for access/normal lookup; `retrieve` for hydration or assembling stored/external data; `fetch` for direct DB rows/results |
| Local object/UI preparation | `load` only for this purpose or an existing surrounding convention |
| Database writes | `insert` for rows, `create` for application records, `update`, `save` for insert-or-update, `delete` for permanent deletion |
| Collections/relations and reset | `add`, `remove` (detach rather than delete the record), `clear` |
| File/stream/request IO | `read`, `write`, `append` |
| Events and registration | `register`, `trigger`, `handle` |
| Requests, checks, UI, lifecycle | `process`; `requires`, `check`, `validate`; `show`, `hide`; `init`/`initialize`; `pre`/`post` |
| Install, conversion, transfer, dispatch | `install`, `migrate`; `convert`, `transform`; `import`, `export`; `send` |

- Prefer established DB naming over novel verbs. Do not introduce generic `find`/`findById`/`findAll`. Reserve `select` for technical SELECT wrappers and `count` for aggregate record counts. Names must reveal side effects; query-like names must not hide persistence.
- In PHP views, compute branch-dependent values first, then assign related template values together. Chain only verified fluent methods returning the same object, one continuation per line; preserve order and side effects.
- In touched PHP/JavaScript, separate a complete conditional chain, `foreach`, or `while` from adjacent statements by one blank line. Keep `} else {`/`} elseif (...) {`/`} else if (...) {` and do/while attached. Do not add padding at enclosing block boundaries, detach documenting comments, or multiply blank lines.
- Apply style to new/touched code only; no unrelated formatting. Whitespace-only changes do not require version bumps.

## JavaScript and Browser UI

- Combine adjacent declarations in the same scope: one comma-separated `const` if all bindings are constant, otherwise one `let`; align long groups on continuation lines. Never merge across executable statements, branches, returns, callbacks, loops, or scopes.
- Avoid form names shadowing native `HTMLFormElement` members (`method`, `action`, `submit`, `reset`, `elements`, `length`, `name`, `target`, `encoding`, `enctype`). Audit affected form/CSRF integrations when adding/renaming controls.
- After AJAX success, synchronize affected UI elements and show confirmation. Reload/navigate only when safe local synchronization is impossible; document the reason in code.
- Load screen scripts via the owning controller's `getHeaderScripts(Vtiger_Request $request)` and `checkAndConvertJsScripts()`, merged with parent scripts in the required order (base before extension). Use matching overlay/quick-preview header methods for those screens.
- Standard loader names are `modules.<Module>.resources.<Script>`. Use explicit paths such as `~layouts/...` only for libraries, cross-layout legacy files, or files outside that namespace. Templates consume assigned `SCRIPTS`; do not add direct script tags when a controller loading path exists.
- Reserve `HEADERSCRIPT` for global install/update hooks, preferably declared in `public array $registerCustomLinks`, never individual screens/actions. Keep only globally required libraries in `layouts/d1/modules/Vtiger/JSResources.tpl`.
- Expose `<Module>_<Script>_Js`; Core resource scripts are the exception and expose `Vtiger_*_Js`. Extend existing Vtiger/Core classes. Keep potentially reusable helpers as controller/class methods rather than nested functions.
- Use existing form validation: shared rules in `layouts/d1/modules/Vtiger/resources/validation.js`, template field metadata/data attributes, and module JS only for module-specific rules. Follow Validation for syntax and scripts checks.

## CSS and Styles

- Global skin: `layouts/d1/skins/base/style.less` and generated `style.css`. Shared custom overrides: `layouts/d1/resources/custom.less`/`custom.css`. Module styles belong in the module resources directory and load through its controller CSS path.
- Prefer Bootstrap utilities/existing skin rules for common layout. Do not add template `<style>` blocks for rules that belong in stylesheets.
- Update generated CSS after LESS changes when committed output is expected. Follow Versioning for rendered styles/cache invalidation.

## Translations

- Put labels in `languages/<locale>/<Module>.php`; do not rename technical identifiers to change display text. Reuse centrally owned labels rather than duplicating them locally.
- Every PHP language file, including Settings, has exactly two top-level literal array assignments, each once: `$languageStrings = [...]` and `$jsLanguageStrings = [...]` (empty `[]` allowed). No other variables, appended/repeated assignments, `+=`, merges, includes, or executable assembly.
- When adding/changing/removing a user-facing key, update every locale in the same task, creating missing module files. Align both arrays' key sets across locales, remove stale keys, and translate values rather than copying English unless intentionally language-neutral. Verify file and key parity.

## Dates, Times, and Currency

Apply these checks to the affected value flow, including relevant exports and background execution; do not audit unrelated screens.

- Trace dates/times between user, server/application, database, rendered output, exports, and scheduled jobs. Keep date-only values as calendar dates; convert date-times exactly once between user and database zones.
- Verify relative periods/range boundaries at local midnight, positive/negative UTC offsets, configured week start, and DST days of 23/25 hours. Use UTC, Europe/Bratislava, a negative-offset zone, and a high positive-offset zone, including relevant interactive/background/export contexts.
- Trace money through record/user/base/reporting currencies, storage, calculation, display, exports, and jobs. Verify rate source and conversion direction; normalize before aggregating mixed currencies and prevent missing/double conversion.
- Preserve intermediate precision with existing decimal/currency helpers; apply established rounding at the correct boundary rather than introducing binary floating-point arithmetic.
- Verify matching/mixed currencies, zero/null/negative/large/fractional values, missing/zero rates, inactive currencies, differing decimal scales, and line versus total rounding. Cover affected lists, details, reports, grouping, summaries, charts, PDF/XLS, and background contexts.
- After successful checks, briefly report the verified time-zone/currency behavior in the user's language. If incomplete or failing, state the concrete gap; never claim verification from syntax checks alone.

## Installer Licensing Ownership

Apply this section when changing Installer/Install licensing or related system-update/purchase flows.

- Installer owns license state/contracts (`modules/Installer/models/License.php`), HTTP (`models/Api.php`), and licensed-user count (`models/UserCount.php`). Do not duplicate requests, counting, activation, or entitlements elsewhere.
- Preserve multiple independently validated licenses in `df_licenses` and Installer UI; Membership and product licenses (for example AI/Google synchronization) may coexist.
- Store a newly entered key only after the full API contract: `success === true`, `license === "valid"`, `users_valid === true`. Retain existing stored keys on later failures for display/retry.
- Initial install: `Install_Utils_Model::saveInstallerLicenses()` reads the `licenses` array and legacy `license`, normalizes/deduplicates, and delegates each to `Installer_License_Model::activate()`. No direct Install writes to `df_licenses`.
- Interactive activation is only `modules/Installer/actions/IndexAjax.php::licenseSave()` delegating to `activate()`. Explicit deactivation is only `licenseDelete()` delegating to `deactivate()` before appropriate local deletion.
- Forced manual checks: `modules/Installer/views/IndexAjax.php::licenseCheckProgress()` and `updateInformation()` through `Installer_License_Model::updateAll()`. Forced checks immediately before protected `systemProgress()`/`extensionProgress()` remain part of that requested operation, never global hooks.
- Installer page load: only existing debounced non-forced `modules/Installer/views/Index.php::installer()` -> `check(false)`. No unconditional/forced request.
- Scheduled checking: only `modules/Installer/cron/UpdateLicenses.php`, registered as `InstallerLicenses` by `modules/Installer/models/Install.php`, daily unless explicitly requested otherwise.
- Without active Membership, `Installer_Api_Model` may use existing `/system/v1` for public version status, retaining only version/label and stripping download URLs/folders, checksums, and other protected metadata. Full system packages and extension metadata stay protected; reuse debounced checks without extra requests around retrieval.
- Preserve Core Redirect routes `Membership`/`MembershipOrder`. In each Defalto system-update row without active Membership, render the purchase prompt via `Installer_SystemInstall_Model::getBranding()` in Actions directly below download. Preserve the System block layout; no separate callout row.

## Validation

- Use focused existing checks and relevant manual verification. Do not create unit tests unless explicitly requested; requested tests use the applicable existing Defalto runner and cover meaningful failures/boundaries, not the implementation or documentation alone.
- Run `php -l` on touched PHP/language files when available. Review syntax against the supported PHP range in `composer.json`; a recent interpreter does not prove minimum-version compatibility. Follow the PHP section for inheritance checks.
- Syntax-check touched JavaScript with system/bundled Node and verify the expected class. For changed `layouts/d1/modules/**/resources/*.js`, run or manually check `index.php?module=ITS4You&mode=ScriptsValidator&only_errors=1`. Report unavailable checks and their impact.
- Check translation parity, version bumps, asset loading, and generated CSS when those paths change. Run `git diff --check` for intended changes.
- Select runtime checks from the changed behavior and direct consumers: original failure, normal success, and affected boundaries/permissions. Reuse passing results until edits invalidate them. Do not run every suite by default.
- Distinguish syntax/static, isolated/mocked, HTTP/browser, and live-integration evidence. Check affected HTTP, parsing/rendering, persistence, installation/update/repeat-run, or integration boundaries with an appropriate runtime check; do not present mocks as end-to-end proof.
- Use temporary fixtures or authorized test environments. Keep customer data intact; do not send real campaigns, delete customer files, or change production configuration merely to obtain a PASS. A test plan grants no additional authorization.
- Documentation-only work: review wording, consistency, references, examples, and the intended diff. Skip unrelated runtime suites, deployment, and version bumps.

## Deployment Guidance

- Before changing deployment or deploying, read checkout-local `DEPLOYMENT.md` if present and follow its target, file-selection, and verification instructions.
- After validating functional changes, deploy runtime files before reporting completion when local deployment is configured. Skip documentation-only deployment. `run clean code` requires explicit deployment authorization as specified below.

## User Commands

### `summary`

- Use plain-text Markdown formatting for headings, bullets, emphasis, and links. Do not output HTML tags or HTML entities; use literal characters and ordinary line breaks.
- Print a concise customer-facing summary in the user's language, grouped by owning module with separate headings. Include a separate Core/Vtiger group only when shared changes provide an independent customer-visible benefit; otherwise describe the result once under the owning module without repeating its technical cause.
- Under each module, group changes into added/repaired functionality and restricted/removed functionality. Include a subsection only when it contains actual changes; omit empty subsections and statements such as "No restrictions or removals" or "No added or repaired functionality". Omit modules with no completed changes. Use short bullets, one change each, no nested lists.
- Start each change bullet with `**Place → Screen:**` using visible UI labels. Use one sentence per bullet: location, completed behavior, and practical benefit/restriction when it is not already obvious. State relevant roles and conditions precisely after the location, including any required setting.
- Use a separate bullet only for an independent change. Different entry points, such as login and a menu link, may have separate bullets when each has changed behavior; do not repeat the same result under several modules.
- List restrictions/removals only when users actually lose or have reduced functionality. Preserved behavior and unverified checks do not belong in that subsection.
- Exclude manual scenarios (they belong in `testing`), implementation details, filenames, test output, hashes, and unnecessary introductions unless requested.
- After all module groups, leave exactly one blank line before printing `Review:` once on its own line. Immediately below it, list relevant completed commits as links only, one per line, with no blank lines between the links. Use each verified full GitHub commit URL as both text and destination. No commit titles, separate hashes, bullets, numbering, or code blocks. Omit both the `Review:` line and the links when no commits belong to the summarized work.

### `testing`

- Print a concise manual checklist in the user's language, grouped like `summary`. This command authorizes no test execution, edits, deployment, commits, or push; development/pre-commit validation is separate.
- Use short bullets, one scenario each, no nesting: `**Place → Screen:**` prerequisites/role if needed, action, expected visible result. Use customer language and visible labels; present checks for the user to perform, not passed tests.
- Derive scenarios from completed changes and directly affected workflows: new/repaired behavior and relevant regressions. Add permissions, invalid input, existing data, repeat operations, or cross-module cases only when affected.
- If moving scenarios out of an existing `summary`, preserve only its original test scenarios/grouping; do not expand unless requested. Omit implementation details, filenames, commands, automated output, hashes, and unnecessary introductions unless requested.

### `clean code` / `run clean code`

- Run only when explicitly invoked or a clean-code review/refactor is requested; never automatically after development or during other commands.
- `clean code`: analysis only, findings and proposals; no edits, tests, deployment, staging, commits, or push.
- `run clean code`: analyze and perform scoped behavior-preserving refactoring plus relevant validation. Reuse previous findings only if still valid. No functional/schema/data changes, commits, push, or deployment; deploy only when explicitly requested.
- Review the license and copyright headers of every applicable file in scope. With `clean code`, report missing or incomplete headers. With `run clean code`, add or complete them wherever needed in scope, following the established header and comment syntax for that file type. Preserve existing authorship and third-party notices.
- Use the named scope, otherwise current task changes and direct dependencies, preserving unrelated staged/dirty/new work. If no task scope exists, ask for a target rather than scanning the repository.
- Read affected `MODULE.md`, trace owners/callers, and inspect parent contracts. Apply these review principles without manufacturing findings or imposing arbitrary function-length limits:

| Principle | Review focus |
| --- | --- |
| SRP / MVC | Keep domain rules, persistence, request handling, and presentation with their owners. Cohesive orchestration need not be split solely for length. |
| Prepared template data | Controllers supply ready-to-render data/URLs/flags; models own domain/permission decisions. Move assembly/filtering/aggregation/repeated calls out of Smarty where practical. Keep display loops, simple conditions, translation, formatting, and escaping; enforce authorization server-side. No pre-rendered HTML or elaborate abstractions just to remove every condition. |
| KISS / YAGNI | Smallest useful solution; no speculative interfaces/services/DI/extension points. Verify dynamic consumers before removal. |
| Guard clauses / naming | Follow Naming and Readability; preserve errors, evaluation/permission order, null defaults, transactions, side effects, and cleanup. Comments explain reasons/contracts rather than restating code. |
| Languages | Follow Translations. When consolidating arrays, preserve effective keys/values and duplicate-key/union precedence. |
| CQS | Reads/writes remain distinguishable; respect hydration/caches and atomic writes returning IDs/results. Preserve framework contracts. |
| Composition | Prefer small collaborators for optional behavior when useful; keep required framework inheritance/lifecycle. |
| DRY | Reuse existing abstractions. Normally wait for three occurrences before a new shared abstraction, then compare meaning/ownership/reasons to change. Similar syntax alone is insufficient. Required ownership/domain-predicate extraction can apply once. |

- Report actionable findings with location, observed problem, principle, smallest improvement, and affected contracts/checks; prioritize benefit, effort, and risk. Separate verified findings, uncertainty, recommendations, applied changes, and unverified behavior. Group by module/Core/Vtiger in the user's language.
- Refactor in small steps preserving outputs, permissions, exceptions, data/API semantics, public identifiers, framework discovery, and install/update lifecycle. Report functional issues separately; no broad formatting or unrelated cleanup.
- Follow Documentation, Versioning, and Validation for actual edits. Runtime refactoring still needs the applicable application/resource bump; functional module changes require module versions/guides/changelogs. No bumps for analysis/documentation alone.

### `commits`

- Create requested commits and push the current branch after success unless explicitly told not to push. Run validation, staging, commits, and push from the terminal.
- Review the intended diff, preserve unrelated changes, and follow Testing Before Commit. Prefer existing CLI runners and command-line HTTP checks. Browser access/CRM sign-in is not a prerequisite: keep browser-only checks in manual `testing`, reported as unverified. If a missing check is essential for correctness/security, the blocker rule below still applies.
- Separate shared Core/Vtiger from installable modules when practical; create a separate commit per affected installable module.
- Core/Vtiger message: `Defalto <defaltoVersion>: <short description>` using `version.php`. Module message: `<ModuleName> <moduleVersion>: <short description>` using its declaration. Keep descriptions short/customer-readable, no Conventional Commit prefixes. Documentation/tests-only commits use current versions without bumping solely for the message.
- Report created hashes/short messages and changes intentionally left uncommitted.

## Testing Before Commit

- Plan from the exact intended diff/base, including relevant new files and dependencies; distinguish unrelated staged/unstaged changes. Use affected `MODULE.md` and existing tests. For dependent commits, check the combined integration path too.
- Scale the plan to behavior/risk. For a small change, a short checklist suffices; use a compact scenario table for multiple paths/roles. Each required scenario needs an observable result and a command/runner/UI path, with prerequisites and required/conditional status.
- Cover original failure/requested outcome, ordinary success, behavior to preserve, and direct consumers. Select only applicable boundaries:
  - PHP/business logic: invalid/boundary input, optional modes, supported PHP behavior.
  - Requests/permissions: permitted/denied roles, own/foreign/missing/deleted/wrong-module records, methods, CSRF, direct endpoints.
  - UI: actual controller startup, assets, interaction, save/reopen/preview, AJAX/repeated registration, escaping, affected layouts.
  - Persistence/install/update: new/existing data, install versus update/repair/enable, repeat runs, settings retention, partial failures, temporary-state restoration.
  - Files/integrations: ownership, formats/encodings/paths, temporary/saved state, affected concurrency, linked copies, final output, failure behavior. Follow data through decoding, personalization, rendering, and delivery where relevant.
  - Languages/packaging: real translations/key parity across locales and Settings, asset paths, dependencies, compatible clean install when packaging changes.
  - Core/Vtiger: representative direct consumers, inherited contracts, both affected condition branches; expand only when dependency tracing justifies it.
- Identify reusable evidence, acceptance criteria, missing prerequisites, exclusions, untested risks, and blockers. Execute required checks following Validation; rerun only evidence invalidated by edits. Planning itself does not authorize edits, staging, commits, deployment, or live side effects.
- Resolve patch-introduced failures before committing. Report pre-existing failures/unavailable checks with impact and the smallest missing prerequisite. If an essential correctness/security check cannot run, report the commit blocked rather than silently waiving it. Do not add approval steps for routine authorized checks.

<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Installer Module

Installer manages licenses, Defalto system updates and extension packages. The initial setup wizard belongs to the `Install` module, not to Installer.

## Purpose and Ownership

- Treat this file as durable, verified design memory for `modules/Installer` and its D1 layout assets. Update it when behavior or invariants change; do not append task history or speculative notes.
- Installer owns membership and product-license state, activation rules, entitlement selection, API communication, licensed-user counting, update metadata, package installation, Installer notifications and requirement diagnostics. `Installer_ModulePackage_Model` also owns the validated local module-package flow used by Settings Module Manager.
- Reusable module installation lifecycle behavior stays in `Core_Install_Model`.
- The `Install` module collects, normalizes and deduplicates both plural and legacy singular license input during setup, then delegates every key to `Installer_License_Model::activate()`. It must not call the API model or write `df_licenses` directly.
- Purchase redirects (Membership, Order, Buy, Store, SourceForge and others) are owned by `modules/Core/views/Redirect.php`. Installer only renders the branding from `Installer_SystemInstall_Model::getMembershipBranding()` (`getBranding()` delegates to it).
- SQL stays in Installer models. Views and actions validate requests, select models and render or return responses.

## Entry Points and Authorization

- Installer index, AJAX and requirements views/actions are administrator-only; preserve their permission checks when adding modes. `Installer_PremiumModal_View` is a reusable read-only footer modal for extension users, not an administrator endpoint; do not add privileged mutations to it.
- License activation and reactivation enter only through `Installer_IndexAjax_Action::licenseSave()`, which delegates to `Installer_License_Model::activate()`.
- Explicit deactivation enters only through `Installer_IndexAjax_Action::licenseDelete()`. Call the remote deactivation first and delete local state only when that operation permits it.
- `Installer_Index_View::installer()` may only run the debounced, non-forced `check(false)` (900 s) for each stored license while rendering.
- Forced checks belong only to Installer-owned manual flows (Check license, Check for updates), immediately before a requested protected system or extension installation, and the daily `InstallerLicenses` cron. Never move them into application startup, login, Users lifecycle events, unrelated handlers or unrelated cron tasks.
- Extension uninstall is a confirmed, CSRF-protected write. It is allowed only for modules whose source is `custom` and delegates removal to the Core install lifecycle (`module.preuninstall`, `deleteModule()`).

## License Contract and State

- `Installer_License_Model` owns the contract and persistence of `df_licenses`; `Installer_Api_Model` owns HTTP communication; `Installer_UserCount_Model` owns the count of active, non-deleted users.
- Multiple independently validated licenses coexist. An extension is active only when a valid license explicitly entitles it; Membership does not unlock every extension.
- A license becomes active only when the API contract is complete: `success === true`, `license === "valid"`, `users_valid === true`, expiration data exists, and the local user count does not exceed a positive limit (zero means unlimited). The live local user-limit check keeps applying after a transport failure.
- Persist a newly entered key only after the full activation contract succeeds. On later validation failures keep the stored key and persist the inactive/error state. On transport failures keep both the key and its last verified state and record the connection error so the administrator can see it and retry.
- Keep the API v2 metadata needed for display and entitlement checks: product identity, expiration, canonical user limit, user count and extension entitlements. Never expose license keys in logs or debug payloads.
- The exact EDD `expires = lifetime` sentinel is already supported by `isLifetimeLicense()` and displayed as unlimited expiration. The API must preserve it and skip date parsing for that sentinel. An activation error `expired_license` comes from the API response, not the local expiration display; do not override an API rejection locally.
- A transport failure may include redacted request diagnostics in `last_response.debug` only while the global or session debug flag is active. The license action returns that diagnostic block for administrator inspection; never include query parameters or raw license keys.
- Keep the non-forced check debounce and per-request/process locking. When license state changes, clear the license collection and all Installer runtime caches (`Installer_Cache_Model` holds the request-local collection and ID hydration caches; invalidate the affected entry and collection after persistence) and the system/extension session metadata.
- `Installer_License_Model::getErrorHelp()` owns ordered, localized troubleshooting steps. Failed activation responses return them for the license modal; render response strings as text, retain the entered key and put support last. Opening the modal may show a stored error but must not trigger a license request. Unknown error codes use a translated inactive message and generic troubleshooting.
- The activation response keeps `help` as an array of plain descriptions for older clients; titled step objects go in `helpSteps`, which the current renderer prefers while still accepting legacy text arrays. Do not change the type of an existing response field.
- `Installer_License_Model::getMembershipLicenseInfo()` exposes the membership license key, site URL and local state to the webservice operation `membership_license` (registered by `Core_WebserviceOperation_Model`). It only reads stored data and never calls the license API; the calling service (AI Connector (MCP), portal) performs the check itself.

## API and Metadata Boundaries

- Use the API only through `Installer_Api_Model`: `/license/v1` for license actions, `/extension/v1` for the public catalog and licensed packages, `/system/v1` for system metadata. The model also centralizes URL normalization, the licensed-user count in requests, cURL-based HTTPS transport with the legacy network client as a fallback, a 5-second connection timeout and 75-second request timeout, transport-error classification, JSON validation and redaction. The request timeout must remain longer than the API server's outbound EDD timeout so the Installer can receive the final diagnostic response.
- Without an active Membership license the system endpoint may return public update status. Keep only `version` and `label` and blank or remove download URLs, package folders, checksums and every other protected package field.
- The unauthenticated `/extension/v1` response is the canonical visible catalog. Entries without download URLs stay visible; only packages with a download URL and folder in that response get the locally assigned `installer_public_download` flag. Never trust an API-provided flag to bypass licensing.
- Protected package metadata is fetched only for valid licenses with the matching entitlement and only enriches modules already in the public catalog; it must not add a module to the list. Tag packages with their `installer_license_id`; metadata from an unrelated license must not overwrite an entitled package or public download.
- `Installer_SystemInstall_Model` and `Installer_ExtensionInstall_Model` own their session caches. Reuse them instead of adding API calls and clear them after forced checks and successful state-changing operations. The extension session catalog has format version 3, which invalidates older catalogs that allowed protected responses to add non-public entries.

## System Update Flow

- `systemModal()` retrieves release notes through `Installer_SystemInstall_Model::getChangelogPreview()` only after resolving the requested system catalog entry. `Installer_Api_Model::getSystemRelease()` reads the public official GitHub release by exact numeric tag, with a `v`-prefixed fallback only on HTTP 404. Never substitute the latest release for an unmatched target or use GitHub package URLs for installation. No credentials or license data are sent to GitHub.
- Release-note lookups use verified HTTPS, no redirects, 3-second connection and 8-second request timeouts, and a 256 KiB response limit. Only matching published stable releases and at most 128 KiB of description are accepted. Missing notes and transport/API failures have distinct non-blocking UI states. Session caching lasts one hour for available notes and five minutes otherwise; `clearCache()` clears release notes with system metadata.
- Render release Markdown using the bundled Michelf parser with raw HTML disabled, followed by a restricted HTMLPurifier allowlist. `getChangelogMarkdown()` inserts a blank line before top-level lists immediately following text because GitHub accepts that syntax but Michelf otherwise renders a paragraph; preserve fenced code and existing list items. Category headings and lists are preserved; scripts, images, event attributes and unsafe URL schemes are excluded. The preview lives inside the existing pre-update information container and leaves all three confirmations and the installation/license flows intact.
- Require an active Membership license and force-check it immediately before a protected system update. Reject the update if the refreshed license is invalid or protected download metadata is missing.
- Always preserve Installer paths during system ZIP extraction: update Installer independently before updating the system, so a system package cannot downgrade it. Also preserve every extension entitled by the Membership license.
- Apply the API-provided SHA-256 checksum when present, download and extract, run the Composer dependency install, apply database migrations, and commit staged files only after every step succeeds. If any step fails (including Composer or migration), roll back the staged files. Do not bypass `Installer_Download_Model` or commit files before the database work finishes.
- System release packages must contain matching root `composer.json` and `composer.lock` files. Neither is a customer configuration file: extract, back up and roll back both through `Installer_ZipArchive_Model`. Keep `composer install` using the released lock; never resolve new dependency versions automatically after a failure. Before publishing a system package, run `composer validate --strict` and resolve any reported manifest/lock mismatch.
- The System block shows Membership status in its header, version/update state in the content column and actions in the Actions column. The update button opens a modal that requires three confirmations (database backup, source backup, system requirements checked). When Membership is inactive, `getBranding()` renders below the action in every system row. Without protected download metadata the action falls back to the public SourceForge download via `Redirect`.
- Version information stays visible without a license. When the public API identifies the current release, render the normal up-to-date state instead of an empty update message. "Check for updates" (`updateInformation`) is offered only when the system is current and the session cache is older than 60 seconds; it updates all licenses, clears the extension and system caches and reconciles notifications.

## Extension Install Flow

- Extension versions remain strings throughout catalog normalization, module-file reading, ZIP inspection, manifest validation, changelog parsing and Core installation metadata. Both two-component (`1.1`) and three-component (`1.1.1`) versions are supported. Use `version_compare()` for ordering, including patch values above nine (`1.1.10` is newer than `1.1.9`); do not use numeric casts or truncate components. Module declarations, catalog packages, optional manifests and newest changelog headings must identify the same package version. Installer's own current-version prerequisite also accepts three-component versions.

- `Installer_UpdateRequirement_Model` gates system updates, catalog previews/installations and uploaded module ZIP previews/installations against the public catalog's Installer version. Fetch public metadata through `Installer_Api_Model::getPublicExtensionInstall()`; its request-local cache is shared with the licensed catalog, never persisted as freshness proof. Recheck at installation entry points, ignoring session catalogs. Equal or newer local versions are current; missing or malformed public versions block system and extension installation. Keep license management and metadata refresh available.
- Installer packages are the only exception to the current-version gate. Reject packages older than the installed or known public Installer version; a validated Installer ZIP can repair Installer when the catalog is unreachable. Existing package identity, compatibility, checksum and lifecycle validation still apply. The next browser request reloads Installer classes after installation.
- The Installer overview displays its own update section above System and disables other installation buttons until Installer is current. Legacy Settings Module Manager catalog installation also checks the gate; initial system setup and module enable/disable operations do not.

- Validate module names before lookup or installation and bind each protected package to the license in `installer_license_id`. Force-check that license and refresh catalog metadata immediately before installation; public downloads need no license.
- `Installer_ExtensionInstall_Model` merges API catalog metadata with installed module state; do not duplicate this in views or templates. Read an installed version only from `modules/<Module>/<Module>.php`, never from `vtiger_tab.version`, for display, update comparison and post-install validation.
- List every catalog extension, including products whose package needs a license and is currently unavailable. Do not list local custom modules (including Module Builder modules) just because they are installed.
- Offer installation for every downloadable public package or protected package whose originating license is valid and entitles the module, regardless of its version relative to the installed module. `isInstallAvailable()` delegates availability to `hasDownloadUrl()`, except that Installer packages older than the installed or public version are unavailable. The current-Installer gate applies before other packages can be installed. Keep `hasAvailableUpdate()` strict so only newer versions count as updates; equal and older versions use the Reinstall action.
- `Installer_ModulePackage_Model::getVersionNoticeForVersions()` owns the shared comparison notice for catalog and uploaded packages. `VersionNotice.tpl` displays both versions and an informational message for upgrades or a warning for equal/older packages before confirmation. Never relax manifest/package identity, changelog consistency, minimum Defalto requirements, licensing, or post-install package-version checks when allowing reinstalls or downgrades.
- Install only under the roots `modules`, `layouts` and `languages`; every path must belong to the installed module. Cron handlers live in `modules/<Module>/cron`; a package must never contain a root `cron` directory. Require the standard writable paths and, for a new module, the metadata and privilege paths needed by the install lifecycle.
- Require `<Module>_Install_Model`, validate entity-module table metadata and use the Core `module.postinstall`/`module.postupdate` lifecycle. Preserve and restore an existing module's sharing permission and regenerate module metadata through the Core mechanism.
- Before commit verify that the module exists and is active, that its installed version equals the package version and that its default URL is usable; then clear extension metadata. If a later step fails, roll back copied files, restore sharing state where possible and database error settings, and rethrow the original failure with rollback problems logged separately.
- A package may provide `modules/<Module>/CHANGELOG.md` with newest-first `## <version> - YYYY-MM-DD` headings and plain `- <change>` items (`Installer_Changelog_Model`). The first heading must equal the package version; at most the newest three versions are shown. The date is a display string with no time-zone conversion. A missing changelog stays installable and shows the missing-changelog message; a malformed one (invalid UTF-8, wrong heading, duplicate or unordered versions, size limit) is an error.
- The catalog confirmation downloads and validates the ZIP without extracting it, shows the changelog and starts installation only after the administrator confirms. The installation request downloads and validates the package again and never trusts preview state. The progress UI shows spinner, status, extension name, target version and progress indicator; the technical log stays collapsed unless opened or an error occurs.
- Manually uploaded packages (`Installer_ModulePackage_Model`): derive module name and version from `modules/<Module>/<Module>.php` (exactly one such file) and require `modules/<Module>/models/Install.php`. The application structure may sit at the ZIP root or inside one wrapper directory. `manifest.xml` is optional; when present its name and version must match the module file and its minimum Defalto version is enforced. Equal and older package versions are permitted after the preview notice; existing modules still use `module.postupdate`. Never trust module name, type or version sent back by the browser. The same optional changelog is parsed during inspection and shown on the confirmation screen. Errors propagate unchanged to the central WebUI handler; the model cleans up and rolls back uncommitted files without replacing the original error.

## Package Safety and Recovery

- Use `Installer_Download_Model` for every system or extension package: isolated `cache/installer` workspace, package lock, HTTP(S)-only URL validation, TLS peer verification, redirect limit, timeouts, ZIP signature check, 200 MiB download limit and optional SHA-256 verification.
- Use `Installer_ZipArchive_Model` for extraction: 10,000-entry and 200 MiB uncompressed limits, allowed-root and module-owned-path enforcement, duplicate-target detection, unsafe path rejection, destination containment, protected file/folder skip lists, staging, backups, commit and rollback.
- Do not broaden allowed roots, writable paths or protected-file exceptions without tracing both system and extension update behavior and adding focused regression coverage.
- Keep logs free of raw license keys, credentials, unsafe markup and unescaped attacker-controlled values.

## Installation, Notifications and Requirements

- `Installer_Install_Model` owns the `df_licenses` and `df_notifications` schema, the Installer and Requirements settings links and the daily (86400 s) `InstallerLicenses` cron in `modules/Installer/cron/UpdateLicenses.php`. The cron updates all licenses and then reconciles notifications; keep the interval unless a requirement changes it.
- `Installer_Notification_Model` owns license, system and extension notifications. It reconciles only managed names (`Update Defalto` and names starting with `License ` or `Extension `), removes stale duplicates and emits at most the latest relevant system-version notification.
- `Installer_Requirements_Model` owns server, PHP, database, file-permission and version compatibility checks; unknown future Defalto versions use the current safe requirement profile.
- `Installer_ModuleRequirements_Model` diagnoses registered module assets, cron entries, custom links, event handlers and related lists. Keep it diagnostic; module setup changes belong to the module's install model and Core install APIs.
- Installed extensions get Settings links to their requirements, license and uninstall pages from `Installer_ExtensionInstall_Model`.

## Frontend and Languages

- Keep the available Installer version and current status on the same non-wrapping secondary line, separated by a middle dot.

- Installation buttons blocked by the current-Installer prerequisite use focusable `d-inline-block` wrappers with `data-bs-toggle="tooltip"`, the escaped blocking message in `title` and `aria-label`, and `pe-none` on the disabled button. The shared Bootstrap tooltip initializer supplies hover/focus behavior; do not rely on disabled controls receiving pointer or keyboard events. Installer's own update action remains enabled.

- The Installer update section matches System typography, status icons and update-button styling: version information grows on the left and actions align right, stacking on smaller screens. Pair a large status icon with the installed version and a secondary available-version line. Use a green check for current, a primary up arrow for an available update and a warning triangle when verification is unavailable. Show a compact red badge beside the installed version for blocked states; preserve the full escaped prerequisite message in its `title` and `aria-label` instead of a separate warning column.

- Templates live in `layouts/d1/modules/Installer`, assets in `layouts/d1/modules/Installer/resources`. `resources/Index.js` is loaded through `Installer_Index_View::getHeaderScripts()` as `modules.Installer.resources.Index`; `resources/Index.css` through the owning view's CSS path. No inline style blocks in templates.
- Use Bootstrap components and utilities; the shared skin supplies primary and success button colors. Module CSS is limited to license details sizing, troubleshooting disclosure and clipboard positioning.
- Status labels are Bootstrap badges (`fs-6 fw-bold px-3 py-2`, icons separated by `me-2`). License badges are native dropdown buttons in every state; extension badges are non-interactive. Inactive licenses and up-to-date extensions stay neutral and quieter than available actions.
- The license-details dropdown shows the last successful check, the actual error or the activation success message, and all entitled modules, with a minimum width of `30vw` and a viewport-safe maximum. Manage stays left-aligned in the Actions cell.
- Overview tables use `table-borderless` with `border-top` on body rows; the section owns the bottom outline. Keep the license table wrapper overflow visible so detail and Manage dropdowns are not clipped (`table-responsive` clips them).
- The overview is rendered from server-provided license, system and public-catalog extension models. License usage (active, non-deleted CRM accounts) is shown only for Membership licenses, and a missing limit stays distinct from unlimited.
- Extension names and installed/available versions sit in separate columns; row state comes from `Installer_ExtensionInstall_Model`. Text search combines with the All, Updates and Not installed client-side filters, whose counts describe the whole loaded catalog. Selected filters use `active text-primary`, others `text-body-secondary`; server-rendered defaults and client-side classes (including Clear search) must agree.
- License keys are masked by default. The Manage menu reveals, copies, reactivates or removes a key (removal keeps its confirmation).
- The license field is unboxed and stacked above a bordered warning alert. Troubleshooting uses numbered native details with localized titles and descriptions, only the first expanded, ranked by relevance to the returned error with retry and support last. Server-rendered and AJAX markup must match.
- Labels live in `languages/<locale>/Installer.php` and Settings labels in `languages/<locale>/Settings/Installer.php`; templates translate them. Keep PHP and JavaScript key sets aligned across every locale directory under `languages`, creating either Installer language file where missing. Shared Core labels may stay in the Core language files.
- A full page reload after license activation/deletion or completed extension installation is intentional only where license, menu, module or resource state cannot be synchronized in place; prefer targeted updates otherwise.

## Validation

- Run `php -l` on every touched PHP file and any available focused Installer checks; without standalone tests, use manual PHP scenarios for catalog normalization, public downloads, multiple-license merging and entitlement rejection.
- After changing `layouts/d1/modules/Installer/resources/*.js`, run a JavaScript syntax check and the application scripts validator, and confirm the expected `Installer_<Script>_Js` class is present.
- For functional Installer changes bump both the application patch in `version.php` and the final component of `Installer::$moduleVersion` once. Documentation-only changes need neither.

- Extension installation uses a module-local AJAX request to retain progress output on HTTP errors; the shared app.request wrapper discards that body. The dialog reads the final Installer error log entry as plain text and preserves failed response logs as text. Exceptions still reach the central WebUI handler.

- Index.js showInstallationLog renders system and extension progress as a Markdown-style list using text nodes, emphasizes error entries, and preserves extension completion metadata for the existing redirect flow.

- Extension failures show a role=alert Bootstrap danger status above the collapsed log disclosure; both HTTP failures and responses missing the completion marker use showInstallationError.

- ModuleRequirements::getCustomLinks() uses Core_Install_Model::isCustomLinkDeletion() to omit delete: removal directives from required link diagnostics. These entries must never be reported as missing installable links; execution remains owned by Core module setup.

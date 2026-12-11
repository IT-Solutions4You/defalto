<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Users ownership

- `Users` owns user records in `vtiger_users`; `Users_Install_Model` owns field and schema setup, and `Users::$moduleVersion` is the install/update version.
- `Users_Record_Model::getActiveUserIds()` reads only IDs through the configured clone returned by `getUserTable()`, without hydrating user records. Its `status = Active` condition matches `getAll(true)`, including the existing deleted-row semantics. It is not an authorization API: consumers must separately intersect these IDs with their permitted user list; Core's assignee-group member selection does this on display and save.
- The legacy `DefaultDataPopulator.php` holds system seed data owned by Install and is called only by `Install_InitSchema_Model::initialize()`. It is not part of user creation or updates; see `modules/Install/MODULE.md` for fresh-install tax defaults.
- `Users_Privileges_Model::recalculateSharingRules()` rebuilds the privilege and sharing files of every active user. The global `RecalculateSharingRules()` in `include/utils/UserInfoUtil.php` is only a compatibility facade.
- `Users_Privileges_Model::getPermission()` owns current-user module, action, record ownership and sharing evaluation; `isPermitted()` is its boolean form and the global `isPermitted()` is a compatibility facade. An action permission value of `0` must continue into the record-level ownership and sharing checks; only a missing action entry may take the module-level early-allow path.
- `getDetailViewPermissions()` evaluates the same rules as individual DetailView checks. It loads explicit grants, action rules, and ownership for the supplied batch. Keep decisions scoped to the call and preserve custom related-sharing rules.

## Calendar preference defaults

- `Users_Calendar_View::initializeView()` hydrates the requested user record, falling back to the current user only when no record ID is supplied. `checkPermission()` retains the administrator-or-self boundary. Detail links offer Calendar Settings only to administrators viewing another active user. Calendar templates use `RECORD` for preference values and `getDisplayName()` (escaped) for the target user's heading; `USER_MODEL` remains the signed-in user's UI context. Verify detail/edit and duration defaults with differing administrator and target preferences, and preserve non-administrator access denial.
- `Users_Field_Model::getPicklistValues()` retains the nonempty stored `fieldvalue` for `reminder_interval` when absent from the current options. This is a per-record display option only: it never registers global picklist values or rewrites stored intervals. Empty/new values keep normal defaults; other picklists remain unchanged. Validate editing and saving an unrelated calendar preference with a legacy interval, ordinary intervals, empty values and other picklists.
- `Users_Install_Model` declares `defaultcalendarview` with `picklist_overwrite = true` and exactly ListView, MyCalendar, SharedCalendar and TeamCalendar. Core's standard install/update flow replaces the options with this fixed set, including on repeated updates; custom choices are unsupported. Do not rewrite stored user preferences or add a separate registration method. `Users_Field_Model::getPicklistValues()` uses the installed options without appending calendar defaults at runtime; existing installations must update Users to register the choices. Appointments owns routing and initial selection; Users owns preference display, validation and persistence.
- `Users_Record_Model::getDefaultValues()` supplies missing preferences in `Users::saveentity()`. The reminder interval defaults to `15 Minutes`, the first option installed by `Users_Install_Model`; the start hour remains `07:00`. Explicit non-empty preferences are preserved. Normal saves regenerate the user's privilege file; changing defaults does not repair existing stored values.

## Login completion

- `Users_Authentication_Model::completeLogin()` completes password login after all authentication factors succeed and records login history before selecting a destination. Session `return_params` takes precedence. The first login opens Tour only when `Core_Utils_Helper::isModuleActive('Tour')` permits it; otherwise `index.php` delegates landing-page selection to WebUI. Keep this activity check consistent with the welcome-guides link in Core's TopbarUser partial.

## Persistence encoding

- The shared raw/encoded persistence contract lives in `modules/Core/MODULE.md`. `Users::retrieve_entity_info()` keeps the encoded values runtime callers expect and registers raw database values via `TrackableObject::setRetrievedValue()`; `Users::insertIntoEntityTable()` restores a raw value through `getValueForSave()` only when its field is unchanged.
- Both calls are guarded by `method_exists()`, so Users stays loadable when only the module files are updated and the matching `data/CRMEntity.php` is not deployed yet. In that state it falls back to the legacy assignment and save flow, without raw-value preservation.

## Self-service saves and signature

- `Users_Field_Model::isEditable()` is the server-side authorization boundary for non-administrator saves. `actions/Save.php` and `actions/SaveAjax.php` skip fields that are not editable, protecting the login name, administrator flag, role, profile, status and hidden security fields from crafted requests while preferences remain editable. `is_admin` is forced off for non-administrators.
- `actions/UserSetupSave.php::checkPermission()` permits each user to submit this action only while their own `vtiger_crmsetup` marker is absent. A submitted base currency additionally requires the current user to be an administrator while the setup table is still empty, protecting the global currency database update and related `config.inc.php` write without blocking first-time personal preference setup. `Users_Module_Model` holds a per-installation setup lock from authorization through the setup marker insert so concurrent requests cannot reuse the initial state.
- The signature field is installed as uitype 21, but `layouts/d1/modules/Users/resources/Edit.js::registerSignatureEvent()` attaches CKEditor (full-page mode, from `Vtiger/resources/CkEditor.js`). `Save.php` and `SaveAjax.php` purify signature HTML before persistence; do not replace that with content-format detection.
- `Users_Field_Model::$htmlFields` contains only `signature`. The inherited `isHtmlField()` makes `Vtiger_Text_UIType::getDisplayValue()` return the stored HTML unchanged, so workflow substitution (`VTSimpleTemplate`) keeps the full value including wrappers, styles and breaks. `ITS4YouEmails_Record_Model::getSignature()` separately returns the decoded signature for automatic appending to emails.

## Validation

- `Users_ListView_Model::getRecordActionLinks()` owns row-menu ordering, status/permission conditions and link configuration. `Users_List_View` prepares `LISTVIEW_RECORD_ACTION_LINKS` keyed by record ID; `ListViewRecordActions.tpl` only includes Core's shared dropdown renderer. Preserve active/inactive branches, no self-deletion, username restrictions, editLink's href/data-url, restore's native event and the permanent-delete flag. Endpoints remain the authorization boundary.
- The Users list delegates photo/initials avatar rendering directly to `Vtiger_AssigneeSelect_Js.createAvatar(label, imageUrl)` and its shared `core-assignee-avatar` skin, matching Project assignee selectors without creating a selector controller or native option. The template supplies escaped display names and image URLs; `registerUserAvatars()` runs initially and after `post.listViewFilter.click` so AJAX sorting/filtering/paging and status switches retain avatars. Keep the globally loaded Core AssigneeSelect resource before Users List.js.
- `layouts/d1/modules/Users/ModuleLinks.tpl` reuses the shared module links with the `Users` translation domain; the Settings shell otherwise supplies `Settings:Users`, which does not own Users labels. Keep link identifiers unchanged.
- `Users_TransferOwnership_View` offers active administrators except the current CRM owner. `TransferOwnership.tpl` must show an explanatory, close-only state when that list is empty. This operation changes `vtiger_users.is_owner`, not ownership of CRM records; do not submit it during UI verification.

- The Settings user list renders row actions through `layouts/d1/modules/Users/ListViewRecordActions.tpl`. Its `.editLink` must provide the edit URL, including `parentblock=LBL_USER_MANAGEMENT`, in both `data-url` (consumed by inherited `Vtiger_List_Js::registerEditLink()`) and `href` (native link navigation). The handler appends list return parameters; retain the active-user and module-editability conditions.
- List row models hold translated display values in `get('status')` and database values in `getRaw('status')`, populated by `Vtiger_ListView_Model::getListViewEntries()`. Row action conditions must compare the raw status with `Active`; translated labels must never decide whether to offer edit/password actions or restoration.
- The active-user row menu offers calendar detail/edit links only when `USER_MODEL->isAdminUser()` is true, including the administrator's own row. Reuse the entry's `getCalendarSettingsDetailViewUrl()` and `getCalendarSettingsEditViewUrl()`; the Calendar controller independently enforces administrator-or-self access. Keep calendar actions below the divider and profile actions above it; inactive rows retain only their existing restoration/deletion actions.

- Lint changed PHP. Manually check initial setup acceptance for the first administrator, preference-only setup acceptance for a new non-administrator, rejection of non-administrator currency changes and completed-setup replays, the encoding fallback, editable-field rejection for a non-admin, signature rendering, and workflow HTML preservation (final spacing in a delivered workflow email on a configured instance).

# Record action permissions

- `Users_Privileges_Model::getPermission()` asks `Core_RecordActionPermission_Model::isPermissionActionPermitted()` right after `Core_Readonly_Model::isPermitted()` and before the administrator shortcut, so a record rule narrows edit and delete permissions for every user, administrators included. See `modules/Core/MODULE.md` (Record action permissions).

## Currency separators

- `Users_Record_Model::getDefaultCurrencyValues()` owns decimal/grouping separators and symbol placement: `$user_config` overrides comma, ordinary space and `1.0$` fallbacks; `setDefaultValues()` overrides remain supported. Install field defaults, `Users_Field_Model::getDefaultFieldValue()` and missing-value save defaults share this resolver. The field override covers only these three fields so new-user forms also work with old field metadata; supplied or stored user values retain precedence through the existing edit/save flows. No administrator preference inheritance or data migration is involved.
- Initial installation persists symbol placement in generated `$user_config` and uses it for the first administrator. Public Users source is distributed with the system; verify `modules/Users/Users.php` on the canonical public master branch when the extension catalog omits Users.

- Users_Field_Model::isSpaceSeparatorValue() recognizes ordinary and non-breaking spaces plus single/double HTML-encoded &nbsp; only for currency decimal/grouping separators; empty values remain empty. Both display values and picklist labels use the Users translation domain without rewriting stored content.
- Users_Picklist_Field_Js::getUi() retains the original picklist key for its server-translated label and emits one option per key. Whitespace option values use the existing &nbsp; submission representation. Verify selection, save and reopening for both separators.

## CRM URL boundaries

- Both legacy and handlers/ForgotPassword.php handlers use Core_Utils_Helper::getSiteUrl() for logos and form actions. Record images use the same helper for relative public endpoints. Keep reset token/expiry and one-time ShortURL behavior unchanged.

## Calendar value translations

- `calendar_type` and `calendar_status` labels are owned by `languages/<locale>/PickList/`, resolved with `Vtiger_Language_Handler::buildPicklistModule()` and the Appointments fallback. Keep raw stored values unchanged.
- `Users_Field_Model::CALENDAR_PICKLIST_FIELDS` maps `defaultactivitytype` and `defaulteventstatus` to their Appointments fields. Options delegate to the Appointments field model; saved display values use the same picklist namespace, including custom overrides. Do not duplicate calendar value labels in Users translations.

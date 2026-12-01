<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Picklist settings

- Shared system settings; no independent installable module version. `SaveAjax::add()` and `assignValueToRole()` resolve the special `all` selection with `Settings_Roles_Record_Model::getAll(true)`, including the depth-zero root role. Persistence and cache invalidation belong to `Settings_Picklist_Module_Model`.
- Explicit role selections and the editor's role lists exclude the root through ordinary `getAll()`. Do not change the default globally: other role consumers rely on it.
- Role-dependent values are stored in `vtiger_role2picklist`. New roles copy only their immediate parent's assignments in Settings Roles; adding an all-role value must reach the root for future direct children to inherit it.
- This flow does not backfill historical assignments or change existing child roles. Data repair requires explicit authorization.
- `SaveAjax::add()`, `rename()` and `remove()` pass the field name to `Settings_Picklist_Module_Model::handleLabels()`. The writer owns `languages/<locale>/custom/PickList/<field>.php`, matching `Vtiger_Language_Handler::buildPicklistModule()` and its preferred custom lookup. Do not use module translation files for picklist values.
- Each locale is loaded independently; preserve unrelated server labels and all existing JavaScript labels, serialize both arrays as valid PHP even when empty, and normalize added keys to the trimmed values persisted by the add action. Renaming to the same value must retain its translation. Deletion must not create an otherwise absent file.
- Existing `languages/<locale>/custom/<Module>.php` content is not moved or deleted by runtime label edits. Historical repair requires an explicitly authorized migration; do not add automatic fallback imports.
- Validate label writes in an isolated temporary working directory: add/rename/delete and repeated edits, Unicode/quotes/backslashes, independent locales and fields, existing server/JS translations, deletion of the final value, and actual namespaced language lookup in a fresh request.
- Validate PHP syntax and exercise adding a value for all roles, assigning an existing value to all roles, and creating children under both the root and a restricted parent in the development CRM.

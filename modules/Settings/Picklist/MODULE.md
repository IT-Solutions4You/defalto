# Picklist settings

- Shared system settings; no independent installable module version. `SaveAjax::add()` and `assignValueToRole()` resolve the special `all` selection with `Settings_Roles_Record_Model::getAll(true)`, including the depth-zero root role. Persistence and cache invalidation belong to `Settings_Picklist_Module_Model`.
- Explicit role selections and the editor's role lists exclude the root through ordinary `getAll()`. Do not change the default globally: other role consumers rely on it.
- Role-dependent values are stored in `vtiger_role2picklist`. New roles copy only their immediate parent's assignments in Settings Roles; adding an all-role value must reach the root for future direct children to inherit it.
- This flow does not backfill historical assignments or change existing child roles. Data repair requires explicit authorization.
- Validate PHP syntax and exercise adding a value for all roles, assigning an existing value to all roles, and creating children under both the root and a restricted parent in the development CRM.

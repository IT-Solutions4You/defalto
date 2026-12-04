# Workflow defaults and migration

- `models/Install.php::registerWorkflowTasks` owns the module-provided workflow definitions, conditions, and actions; shared persistence and condition validation belong to Settings Workflows.
- `models/Install.php::migrate()` calls the inherited `migrateWorkflowConditions()` before its other data migrations. Matching and restore rules are documented in `modules/Core/MODULE.md` and `modules/Settings/Workflows/MODULE.md`; do not duplicate them here.
- Validate with PHP lint and manual checks of migration idempotence and module/name matching. Do not infer system ownership from workflow name alone.

## Customer portal sign-in data

- `Contacts_PortalInfo_Model` owns `vtiger_portalinfo` reads and password writes for the API: active portal sign-ins (portal flag, active sign-in, not deleted contact, support dates compared with the server date; `retrieveActiveLogins()` keeps only rows whose stored user name equals the requested one apart from letter case, because the `_ci` collation also matches accented look-alikes), constant-time password verification for `PHASH`, `CRYPT`, `MD5` and legacy plain rows, and `savePassword()` which always stores `password_hash()` with `cryptmode = 'PHASH'`. `ContactsHandler` still creates portal sign-ins with `CRYPT` (bcrypt); the API rehashes them on the next sign-in.

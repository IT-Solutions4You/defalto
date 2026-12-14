<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Installation and data migration

Install is the setup wizard and the shared installation/migration helpers. Licenses, updates and extensions belong to Installer, not to this module.

- `Install_Utils_Model::$registerModules` includes Mention after ITS4YouEmails. Fresh setup and `Migration_Index_View::applyDBChanges()` both call `installAdditionalModulesAndLanguages()`, which delegates each module through `installModule()` to its Core install model. Mention's own lifecycle registers its header script and ModComments handler; its Composer-managed JavaScript dependency remains a system-package dependency. Do not duplicate module registration or add a data migration for this list entry.
- `$registerModules` includes Approvals after InventoryItem: it registers handlers on the inventory modules and InventoryItem, detail buttons on Quotes, SalesOrder, Invoice and PurchaseOrder, and sends mail through ITS4YouEmails. The same `installModule()` path installs it on fresh setups and existing installations; an installation that already has the module keeps its rules (`df_approval_rules`) and requests. No timestamped migration is needed for this entry.

- `Install_InitSchema_Model::initialize()` runs a fresh installation. It creates the base tables, calls `Install_Utils_Model::installTables()`, creates the default roles and profiles, then calls `initProfileModulePermissions()`. `upgrade()` runs the legacy schema files, `installMigrations()`, `saveSMTPServer()` and `saveInstallerLicenses()`.
- `vtiger_role2picklist` schema belongs exclusively to `Core_Role2Picklist_Model`, registered in `Core_CreateTables_Config`. `installTables()` prepares it before default role and picklist assignments are populated and also runs during system upgrades through `Migration_Index_View::applyDBChanges()`. No separate timestamped migration is needed; do not recreate this table or its foreign keys in the base XML schema.
- `createDefaultUsersAccess()` creates roles, profiles and the administrator, then generates administrator privilege and sharing files without seeding groups or group memberships. Default workflows use record owners and Customer Portal defaults to administrator user ID 1; neither requires a seeded group. Keep this policy in fresh initialization only; updates must preserve existing groups and relations.
- `initialize()` alone calls the legacy `DefaultDataPopulator::create_tables()` in `modules/Users/DefaultDataPopulator.php`; its system seed data belongs to installation, not the Users lifecycle. Tax defaults are created separately through `Core_Tax_Model::createDefaultTaxes()` after `Install_Utils_Model::installTables()` has created `df_taxes` through `Vtiger_Install_Model`. Only VAT 23% is seeded directly in `df_taxes`; no legacy tax rows or relation columns are seeded. Keep the empty legacy inventory/shipping tax tables for the upgrade flow. Do not call default registration during updates or change existing tax records.
- `Install_Utils_Model::installTables()` calls `installTables()` on every `<Module>_Install_Model` except `Core`, and returns early when the tables are already installed. `migrateTablesData()` does the same with `migrate()`; `Migration_Index_View::migrateData()` is its caller. A failing module migration is logged and does not stop the others.
- Module tables are installed before the default profiles exist. `initProfileModulePermissions()` then adds only the missing `vtiger_profile2tab` rows and the standard entity-action rows in `vtiger_profile2standardpermissions` (Save, EditView, CreateView, Delete, index, DetailView). It is idempotent; migration `20261016200000` reuses it.
- The dispatcher calls only the module-specific `migrate()`. A module that owns workflow defaults (Accounts, Contacts, HelpDesk, Potentials) calls the inherited `Core_Install_Model::migrateWorkflowConditions()` from its own `migrate()`; workflow regeneration is not a global hook.
- `InitSchema_Model::registerTrashWorkflowTask()` registers only the `VTTrashTask` task type, and only when it is missing. Initial setup and migration `20260915120000` share it. It does not register events, change the queue schema, activate workflows or delete records.
- `saveInstallerLicenses()` combines the `licenses` array with the legacy singular `license` value, trims and deduplicates scalar keys, and delegates each activation to `Installer_License_Model::activate()`. Invalid new keys are not persisted. Do not add other license persistence to Install.
- Installation does not register the administrator or installation with upstream vtiger services. Product links and update communication belong to Defalto-owned redirect and Installer flows.
- Currency-format defaults come from `Users_Record_Model::getDefaultCurrencyValues()`. `ConfigFileUtils` writes decimal separator, grouping separator and symbol placement into generated `$user_config`; `createDefaultUsersAccess()` applies the selected separators and configured symbol placement to the initial administrator. Keep these defaults aligned with Users field/save defaults without rewriting existing users or configuration files during updates.
- Validate changes with PHP lint and manual checks of migration ordering and idempotence. A workflow migration must preserve modern conditions, task definitions, status, scheduling and creation metadata.

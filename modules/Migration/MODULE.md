# Migration runtime

## Application version ownership

- `Migration_Module_Model` owns the migration version comparison and the update of `vtiger_version` after a successful migration.
- The latest source version comes from `$defalto_current_version`, which is defined by `version.php`. Do not use the removed `vtiger_current_version` global.
- `getDBVersion()` reads the installed database version, while `getLatestSourceVersion()` returns the running application version.
- Links shown by the migration wizard use `Core/Redirect` modes for Defalto documentation, community, videos, social pages, and release notes. Do not add direct upstream vtiger URLs to templates or translations.

## Validation

- `540_to_600RC.php` must not register the historical `(31, Campaigns)` reference: fresh installation already seeds Campaigns correctly. New field types use the shared install registries, not legacy migration inserts. `Core_WebserviceReferenceType_Model` owns the authorized repair: migration `20261209140000` deletes only `Campaigns` reference rows joined to `uitype=101`, regardless of their IDs. It preserves Users references, legitimate Campaigns references, other mappings and all record values, and is safe to repeat.

- Fresh installations do not seed shipping taxes. The legacy `540_to_600RC.php` shipping-field cleanup must skip its DELETE when the shipping tax list is empty to avoid an invalid `IN ()` clause. Existing shipping tax lists retain the original cleanup behavior.
- Fresh-install VAT is registered directly in `df_taxes`, leaving `vtiger_inventorytaxinfo` empty. The legacy `660_to_700.php` tax-label update must skip its CASE/IN query for an empty tax field list; upgrades with legacy taxes retain their original label update. The existing Core tax conversion has no legacy tax rows to copy on fresh installs.

- `vtiger_shorturls` schema belongs exclusively to `Core_ShortURL_Model`, registered in `Core_CreateTables_Config`. Initial installation prepares it through `Install_Utils_Model::installTables()` before running legacy upgrades. Do not recreate or alter it in legacy or timestamped migrations.

- Run `php -l modules/Migration/models/Module.php` after changing the migration model.

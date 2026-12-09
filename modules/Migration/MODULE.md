# Migration runtime

## Application version ownership

- `Migration_Module_Model` owns the migration version comparison and the update of `vtiger_version` after a successful migration.
- The latest source version comes from `$defalto_current_version`, which is defined by `version.php`. Do not use the removed `vtiger_current_version` global.
- `getDBVersion()` reads the installed database version, while `getLatestSourceVersion()` returns the running application version.
- Links shown by the migration wizard use `Core/Redirect` modes for Defalto documentation, community, videos, social pages, and release notes. Do not add direct upstream vtiger URLs to templates or translations.

## Validation

- Fresh installations do not seed shipping taxes. The legacy `540_to_600RC.php` shipping-field cleanup must skip its DELETE when the shipping tax list is empty to avoid an invalid `IN ()` clause. Existing shipping tax lists retain the original cleanup behavior.
- Fresh-install VAT is registered directly in `df_taxes`, leaving `vtiger_inventorytaxinfo` empty. The legacy `660_to_700.php` tax-label update must skip its CASE/IN query for an empty tax field list; upgrades with legacy taxes retain their original label update. The existing Core tax conversion has no legacy tax rows to copy on fresh installs.

- `vtiger_shorturls` schema belongs exclusively to `Core_ShortURL_Model`, registered in `Core_CreateTables_Config`. Initial installation prepares it through `Install_Utils_Model::installTables()` before running legacy upgrades. Do not recreate or alter it in legacy or timestamped migrations.

- Run `php -l modules/Migration/models/Module.php` after changing the migration model.

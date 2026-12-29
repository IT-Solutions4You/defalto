# Workflow defaults and migration

- `models/Install.php::registerWorkflowTasks` owns the module-provided workflow definitions, conditions, and actions; shared persistence and condition validation belong to Settings Workflows.
- `models/Install.php::migrate()` calls the inherited `migrateWorkflowConditions()` before its other data migrations. Matching and restore rules are documented in `modules/Core/MODULE.md` and `modules/Settings/Workflows/MODULE.md`; do not duplicate them here.
- Validate with PHP lint and manual checks of migration idempotence and module/name matching. Do not infer system ownership from workflow name alone.

# Discount fields

- `discountid` (label `Discount`) and `discountexceptionid` (label `Discount Exception`) are uitype 10 references to the modules Discounts and DiscountExceptions, columns of `vtiger_account`, defined in `models/Install.php` in the block of `pricebookid`. They decide the automatic item discounts of the account; the logic is documented in `modules/InventoryItem/MODULE.md`. The related list Accounts of both modules uses these fields.

# Discounts widget

- The summary view has a "Discounts" widget (left column) owned by InventoryItem: the assigned discount and discount exception and the automatic discounts the account gets today. It is registered and rendered by InventoryItem (`InventoryItem_Install_Model::$registerSummaryWidgets`, `InventoryItem_Widget_View::showAccountDiscounts()`) and shown only when automatic discounts are configured; see "Account overview" in `modules/InventoryItem/MODULE.md`.

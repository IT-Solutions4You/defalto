# Workflow defaults and migration

- `models/Install.php::registerWorkflowTasks` owns the module-provided workflow definitions, conditions, and actions; shared persistence and condition validation belong to Settings Workflows.
- `models/Install.php::migrate()` calls the inherited `migrateWorkflowConditions()` before its other data migrations. Matching and restore rules are documented in `modules/Core/MODULE.md` and `modules/Settings/Workflows/MODULE.md`; do not duplicate them here.
- Validate with PHP lint and manual checks of migration idempotence and module/name matching. Do not infer system ownership from workflow name alone.

# Discount group

- `discount_group` (picklist, uitype 15, label `Discount group`, values A, B, C; table `vtiger_discount_group`) is defined in `models/Install.php` in the block of `pricebookid` and added to installed systems by migration `schema/migrations/2026/12/20261209160000.php` (`installNewFields()`). It is the default column field of the InventoryItem automatic discount matrix; the matrix logic is documented in `modules/InventoryItem/MODULE.md`.

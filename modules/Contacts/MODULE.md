<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Workflow defaults and migration

- Contact image uploads use Core's legacy upload filter to keep files selected under Attachments in related Documents. Validate saving a contact with both a profile image and a document in the same form.

- `models/Install.php::registerWorkflowTasks` owns the module-provided workflow definitions, conditions, and actions; shared persistence and condition validation belong to Settings Workflows.
- `models/Install.php::migrate()` calls the inherited `migrateWorkflowConditions()` before its other data migrations. Matching and restore rules are documented in `modules/Core/MODULE.md` and `modules/Settings/Workflows/MODULE.md`; do not duplicate them here.
- Validate with PHP lint and manual checks of migration idempotence and module/name matching. Do not infer system ownership from workflow name alone.

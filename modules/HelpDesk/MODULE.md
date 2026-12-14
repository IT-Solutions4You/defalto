<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Workflow defaults and migration

- The ticket's legacy attachment handling skips the Core record upload field. Files chosen under Attachments are available under the ticket’s Documents after saving.

- `models/Install.php::registerWorkflowTasks` owns the module-provided workflow definitions, conditions, and actions; shared persistence and condition validation belong to Settings Workflows.
- `models/Install.php::migrate()` calls the inherited `migrateWorkflowConditions()` before its other data migrations. Matching and restore rules are documented in `modules/Core/MODULE.md` and `modules/Settings/Workflows/MODULE.md`; do not duplicate them here.
- Validate with PHP lint and manual checks of migration idempotence and module/name matching. Do not infer system ownership from workflow name alone.

# Ticket-to-FAQ conversion

- `Faq_Record_Model::getInstanceFromHelpDesk()` maps the ticket fields, solution, and comments into a draft FAQ record.
- `HelpDesk_Record_Model::getCommentsList()` delegates comment visibility filtering to `ModComments_Record_Model::getPublicCommentContentsByRecord()`; internal comments must never be included in FAQ content.
- Preserve comment order when composing the FAQ answer.
- Validate with PHP lint and a conversion containing both public and internal ticket comments.

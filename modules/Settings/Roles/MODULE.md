<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Role settings

- Shared system settings; no independent installable module version. `Settings_Roles_Record_Model::save()` creates roles and copies `vtiger_role2picklist` assignments, including sort order, from the immediate parent only. Editing or moving an existing role does not recopy assignments.
- `getAll()` excludes depth zero by default; `getAll(true)` includes the root. Picklist all-role writes explicitly include the root so future direct children inherit those values. Do not broaden ordinary role selectors or inheritance to a union of unrelated roles.
- Role records and hierarchy live in `vtiger_role`; profile and picklist mappings remain owned by their established settings models. No historical assignment repair is implicit in role creation.
- Validate inheritance in the development CRM under Organization and under a parent with restricted picklist values.

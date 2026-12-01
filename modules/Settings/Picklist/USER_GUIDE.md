<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Picklist Editor

Administrators manage dropdown values in **Settings → Picklist Editor**. Choose a module and field to add, edit, order or remove values.

New and renamed values register their labels in the translation file for the selected dropdown field in each installed language. Translations maintained there are used when displaying dropdown values, including calendar types. Different fields keep separate translation files, so editing a value does not change translations in another field.

Existing translations for other values remain unchanged. Historical translations saved in the old module-specific location are not moved automatically by this update.

For role-dependent fields, **All Roles** assigns the selected values to every role, including the top-level Organization role. This applies both when adding new values and assigning existing values. Organization remains hidden in the manual role selector.

A new role inherits the values assigned to its immediate parent. Values assigned to Organization are therefore available to roles created directly below it. Choosing specific roles keeps the assignment limited to those roles.

Changing all-role assignments does not automatically repair other historical assignments or update existing child roles through inheritance.

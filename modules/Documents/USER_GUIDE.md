<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Documents

Documents stores files uploaded by users and makes them available from document records and related CRM records. Documents can be organized into folders, marked active or inactive, previewed when their type is supported, and downloaded according to user permissions.

Files selected under **Attachments** while creating a supported record appear in that record’s **Documents** tab after saving.

Document lists can be sorted by available document fields in ascending or descending order. Invalid or unavailable sort fields are rejected to keep list and record navigation safe.

## File storage

Administrators can set `$storage_directory` in `config.inc.php` or `config_override.php` to choose where newly uploaded attachment files, including Documents, are stored. When the setting is missing or empty, the application uses `storage/` in the application directory.

An absolute directory outside the public web directory is recommended. The PHP process must be able to create folders and write files there. The configured directory affects new uploads only; existing documents continue to use their previously stored locations.

Document files are grouped automatically into year, month, and week folders. Include the configured directory in the system backup even when it is kept separately from the application files.

# Restricted documents

When editing or deleting a document is restricted (for example by a workflow), the Edit and Delete actions of its row in the list are hidden. The restriction is listed in the **Restricted actions** box of the document.

## CRM links

PDF, audio and video previews use correctly formed CRM links even when the configured CRM address ends with a slash.

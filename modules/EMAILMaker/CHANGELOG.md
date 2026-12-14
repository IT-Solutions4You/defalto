## 1.8 - 2026-12-14

- The Defalto AI Connector can list the variables of a module and create, read, change and restore e-mail templates with the same editing and sharing permissions as the CRM. Every change is checked for unsafe HTML and unknown variables and is backed up first, so a previous version can be restored.

## 1.7 - 2026-12-08

- Restricted saving and deleting self-defined labels and their translations to administrators, including direct requests and bulk deletion.

- Added missing English labels to every supported language for EMAILMaker screens, settings and confirmation messages while retaining existing translations.
- Amount fields with their own currency now include the correct currency symbol in e-mail templates, including related-record amounts.
- Preserved existing recipient rules when their source becomes unavailable to the editor.
- Fixed repeated recipient-row initialization and resolution of related user email fields.

- Added automatic Cc and Bcc recipients from record email fields, related records, the owner, the sender, specific users and groups.
- Show configured recipients in template details and let senders change the resolved addresses before sending.
- Resolve copies separately for every record in mass sending and skip empty or unavailable addresses.

## 1.6 - 2026-11-02

- Corrected duplicate slashes in company image and starter-template image addresses.
- Restored saving e-mail templates without selecting a module.
- Fixed duplicate template ID errors when creating, duplicating or importing e-mail templates.

- Corrected recipient suggestions in To, Cc, and Bcc so user names display accented characters correctly and no HTML tags are shown.

## 1.3 - 2026-10-29

- Secured template list sorting, module filtering, and selected-template exports against manipulated request parameters.
- Corrected current date and time variables to use the generating user's time zone and 24-hour time format.
- Secured template and display-condition saving, theme deletion, and profile-permission settings against unauthorized changes.
- Removed obsolete legacy database storage that is no longer used by current Email Maker functionality.
- Kept decimal places and separators in amounts before the first e-mail template is saved.
- Restored Product Block Templates editing through the shared Inventory Items Block editor.
- Unified product-block templates with PDFMaker and PDFMaker Pro and added two starter layouts for an empty template store.
- Product block templates can be created globally for all inventory modules or for one selected module.

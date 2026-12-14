## 0.9 - 2026-12-14

- The Defalto AI Connector can list the variables of a module and read, change and restore the bundled PDF templates (description, body, header, footer, page format, orientation and margins). Every change is checked for unsafe HTML and unknown variables and is backed up first, so a previous version can be restored.

## 0.8 - 2026-12-02

- Fixed PDF generation for records without a number, which failed while building the file name.
- Added PDF template listing and saving generated PDFs as Documents for the Defalto AI Connector, following the same record, PDF export, and Documents permissions as the CRM.
- Amount fields with their own currency now retain their saved amount and show the correct currency symbol in PDFs.
- Corrected company logo and relative PDF image URLs when the CRM address ends with a slash.

## 0.7 - 2026-10-29

- Protected template saving with profile permissions and request validation, and isolated template previews from executable content.
- When a record rule restricts the PDF export of a record (record action permissions in the core, for example while a quote waits for approval), the Export to PDF button is disabled with the reason and downloads and previews of that record are refused. Without the record action layer in the core PDF Maker behaves as before.

## 0.6 - 2026-10-28

- Restricted PDF downloads and previews to records the current user is allowed to view.
- Completed and aligned PDF Maker translations for every language included with Defalto.
- Product Block Templates now open in the shared Inventory Items Block editor.
- Unified product-block templates with EMAILMaker and added two starter layouts for an empty template store.
- Product block templates can be created globally for all inventory modules or for one selected module.

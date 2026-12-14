# Attachment images

- PDF generation reads user, contact, product and record images through `Core_Storage_Model` physical paths (`PDFContentUtils`). Both legacy relative attachment paths and configured absolute paths are supported. Do not replace them with browser URLs without validating the PDF renderer.
- Browser image-selection modals use `Core_Storage_Model::getAttachmentPublicUrl()` and must never expose a physical attachment path as an image URL.
- PDFs saved as Documents (`createPDFAndSaveFile`) and PDFMaker uploads go to the directory chosen by `decideFilePath()`, which is owned by the shared Core storage flow.

# Edition and versioning

- The bundled `PDFMaker` module is the Free edition (`PDFMaker_PDFMaker_Model::$version_type` is `Free`) and uses its independent `0.x` module-version line.
- Public Installer catalog metadata under the `PDFMaker` name can describe the separately distributed Pro edition. Do not use that version to bump the bundled Free module.

# Product block management

- Product-block list, edit, save and delete are owned by the Core Inventory Items Block components (`module=Core&view=ProductBlocks`, linked from Settings, Inventory). PDFMaker has no ProductBlocks view of its own. PDFMaker and PDFMaker Pro use the same compatibility routes as EMAILMaker.
- Templates are shared with EMAILMaker in `df_inventoryitems_block` (`Core_InventoryItemsBlock_Model`). The legacy `vtiger_pdfmaker_productbloc_tpl` table is still created by the installer but not used at runtime.
- Global rows with an empty module are available to every supported inventory document module. Core installs two global starter templates only when the shared table is empty.

# E-mail template links

- EMAILMaker links e-mail templates to PDFMaker templates in `df_template_rel`. `PDFMaker_PDFMaker_Model::getAvailableTemplates()` supplies the offered templates (user permissions, active status, display conditions). Details are in `modules/EMAILMaker/MODULE.md`.

# Languages

- PDFMaker owns its user-facing labels in `languages/<locale>/PDFMaker.php`; the same file also supplies labels rendered from PDFMaker Settings screens.
- Every locale shipped under `languages/` must provide the complete PDFMaker PHP and JavaScript key sets. Use `languages/sk_sk/PDFMaker.php` as the structural key reference and keep technical identifiers, URLs, file-system paths, HTML, placeholders, and product names unchanged while translating their surrounding text.

# PDF generation permissions

- `CreatePDFFromTemplate` and `IndexAjax::getPreviewContent` resolve the source module from the requested CRM record and require `DetailView` permission for that record before calling `PDFMaker_checkGenerate_Model::generate()`. Never trust the client-provided `source_module` or `relmodule` as the authorization owner.
- Keep direct downloads and inline or attachment preview content behind the same record-level permission boundary.

# Template authorization and preview

- `SavePDFTemplate` requires a POST request with a valid CSRF token, PDFMaker module access, and an existing, non-deleted template that the current PDFMaker profile may edit. The action must authorize from stored template state, not request-supplied module data.
- PDFMaker profile operations are stored in `vtiger_pdfmaker_profilespermissions`; `PDFMaker_PDFMaker_Model::isTemplateEditable()` owns the write decision.
- Template HTML is encoded while it is held in the parent page and rendered only inside sandboxed preview iframes. Keep scripts disabled in previews while preserving HTML used by CKEditor and PDF generation.

# Record action permissions (PdfExport)

- `PDFMaker_Module_Model::getPdfExportDenyReason()` is the only place that asks the core layer (`Core_RecordActionPermission_Model::ACTION_PDF_EXPORT`); it returns null when the class does not exist, so PDF Maker behaves as before on a core without the layer. Never call `Core_RecordActionPermission_Model` or render `Core/RecordActionDenied*.tpl` from PDF Maker without going through it.
- `PDFMaker_checkGenerate_Model::generate()` throws the reason before the PDF is built, which covers the download (`CreatePDFFromTemplate`) and the preview (`IndexAjax::getPreviewContent`). `PDFMaker_CreatePDFFromTemplate_Action` (`mode=checkRecords`) lets `PDFMakerFreeActions.js` (`checkExportableRecords()`) show the reason before downloading or previewing. The detail button template `GetPDFButtons.tpl` (DETAILVIEWBASIC `template:` link) and `PDFMaker_GetPDFActions_View` render `Core/RecordActionDeniedButton.tpl` (disabled button with the reason) or `Core/RecordActionDenied.tpl` for a denied record. The record id of the button comes from `$RECORD` (a `Vtiger_Record_Model` in the detail view) before `$ID` (`GetPDFActions`) and `$RECORD_ID`, because the detail view assigns an empty `$RECORD_ID`.
- PDFs attached to e-mails are filtered by ITS4YouEmails in the core (`removePdfDeniedRecords()`).

## CRM URL boundaries

- EditFree logo URLs and checkGenerate::fixImg() relative image sources use Core_Utils_Helper::getSiteUrl(). Retain the existing absolute-source detection and renderer contract.

# Amount currency rendering

- Free `PDFContent::replaceFieldsToContent()` handles uitype 35 before generic currency conversion. It formats the stored amount using PDFMaker decimals and separators and delegates the symbol to `Core_AmountCurrency_Model` with the exact source record, including related records. Document and user currency rates must not be applied to these values.

# Webservice model (AI Connector / MCP)

- `models/Webservice.php` (`PDFMaker_Webservice_Model`) is the only PDF Maker API used by the core webservice operations `pdf_templates` and `pdf_generate` (`include/Webservices/Pdf.php`) and by the PDF attachment check of `email_send` (`ITS4YouEmails_Webservice_Model`). PDF Maker Pro ships its own class with the same name; both editions must keep exactly the same public API, return shapes, error codes and English messages:
  - `getInstance(): self`;
  - `getTemplates(int $recordId): array` – list of `['id' => string, 'name' => string, 'description' => string, 'default' => bool]`;
  - `getLanguages(): array` – active CRM languages as `['code' => string, 'label' => string]`, read through `Vtiger_Language_Handler::getAllLanguages()` (never the `$_SESSION` cache of `GetAvailableLanguages()`);
  - `canSaveDocument(): bool` – Documents active and `isPermitted('Documents', 'CreateView')`;
  - `generateDocument(int $recordId, int $templateId, string $language = '', string $title = ''): array` – `['document_id' => int, 'file_name' => string]`.
- Record access: existing non-deleted record (`RECORD_NOT_FOUND`), `DetailView` on the record, active PDF Maker with `checkPermissions('DETAIL')` (the free edition keeps its administrator shortcut) and the PdfExport record-action rule (`getPdfExportDenyReason()`). Permission failures throw `WebServiceException` with `ACCESS_DENIED`; an inactive language throws `INVALID_PARAMETER`.
- Free edition: `getAvailableTemplates()` returns the one template of the record module (`is_default` 3, reported as default). `generateDocument()` only accepts an id from that list; `createPDFAndSaveFile()` renders the module template and names the file from the record number.
- `generateDocument()` creates the Document like the Pro `SaveIntoDocuments` flow: Documents defaults, `notes_title` from the title or file name, internal file, assigned to the current user, `insertintonotesrel()`, then `createPDFAndSaveFile()`; the returned file name is read back from the Document.
- `PDFMaker_PDFContent_Model` changes the current user model language while rendering; `generateDocument()` restores it sequentially after generation (no try/finally).
- Template operations (`include/Webservices/Template.php`, `maker=pdf`), same API in both editions:
  - `getTemplateVariables(string $moduleName): array` – `Core_TemplateVariables_Model::getInstance('pdf')->getVariables()`; Pro adds its own variables as extra groups;
  - `createTemplate(array $element): array` – free edition: `ACCESS_DENIED` "Creating PDF templates needs PDF Maker Pro.";
  - `getTemplate(int $templateId): array` – summary + `content {body, header, footer}` + `backups`;
  - `updateTemplate(int $templateId, array $element): array` – free edition changes only `description`, `body`, `header`, `footer`, `format`, `orientation`, `margins` (cm); `name`, `file_name`, `sharing`, `members`, `is_default`, `is_active` → `INVALID_PARAMETER` "Changing … needs PDF Maker Pro.";
  - `restoreTemplate(int $templateId, int $backupId): array` – restores `vtiger_pdfmaker` description/body and the settings row except `templateid`, `owner`, `sharingtype`, `is_portal`, `is_listview`.
- Template access: active PDF Maker, module privilege and `checkPermissions('DETAIL')` for variables/get; `isTemplateEditable()` for update/restore; `DetailView` on the template module (`Core_TemplateWebservice_Helper::getTargetModule()`). HTML parts go through `Core_TemplateHtml_Helper`, variables through `Core_TemplateVariables_Helper`, and `Core_TemplateBackup_Model::saveBackup()` runs before every write. Header and footer are TEXT columns (65 535 bytes). The free edition reports `used_by_others` = `["template used by all users"]`, sharing `public`, active and default.

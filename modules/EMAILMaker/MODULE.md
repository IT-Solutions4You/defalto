# Ownership across the email modules

- Every locale has module and Settings language files containing the literal `$languageStrings` and `$jsLanguageStrings` arrays, once each. Use `en_us` as the required key baseline for each matching dictionary; preserve existing locale-specific keys and translations. Keep all entries inside the two initial arrays. Validate PHP syntax, baseline key coverage and the two-variable structure in every locale.

- EMAILMaker owns e-mail templates (storage, editing, display conditions, links to PDF Maker templates) and placeholder rendering (`EMAILMaker_EMAILContent_Model`). It also owns the template and PDF selection in the send window (`IndexAjax::showComposeEmailForm()`, `SelectEmailFields.tpl`).
- ITS4YouEmails owns Emails records, composing, MIME/SMTP delivery, attachments and open/click tracking; it calls EMAILMaker rendering through `ITS4YouEmails_Record_Model::retrieveContent()`. See `modules/ITS4YouEmails/MODULE.md`.
- MailManager owns IMAP mailboxes and saved-message data; reply/forward composing and sending are delegated to ITS4YouEmails.
- The workflow email task (`modules/com_vtiger_workflow/tasks/VTEmailTask.inc`) renders through EMAILMaker, then creates ITS4YouEmails records with source `WF`.
- Record action rules (`Core_RecordActionPermission_Model::ACTION_EMAIL_SEND`): `GetEMAILActions` renders `Core/RecordActionDeniedButton.tpl` (`mode=getButtons`, container `EMAILMakerContentDiv`) or `Core/RecordActionDenied.tpl` for a denied record, and `IndexAjax::showComposeEmailForm()` shows `Core/RecordActionDeniedModal.tpl` when every selected record is denied; the PDF templates are left out when the PDF export of every permitted record is denied (`getPdfAttachmentMessage()`, `RECORD_ACTION_PDF_SKIPPED_MESSAGE` in `SelectEmailFields.tpl`); sending itself is checked in ITS4YouEmails (`ComposeEmail`, `MassSaveAjax`).

# Recipient search

- `EMAILMaker_Module_Model::searchEmails()` owns the autocomplete result contract used by the ITS4YouEmails composer for To, Cc and Bcc. Result labels for every supported module, including Users, are decoded plain text in the form `Name (address)`; do not include HTML tags because Select2 renders the `text` value as text.

# Email content rendering

- `VTEmailTask::getContents()` runs `getContent(false)` before workflow variable substitution; `ITS4YouEmails_Record_Model::retrieveContent()` runs recipient-aware `getContent(true, ...)` again before assigning the mailer body. Keep both passes in view when diagnosing formatting.
- Current date and time placeholders are generated together in `EMAILMaker_EMAILContent_Model::replaceCurrentDate()` from one instant converted by `DateTimeField` to the current user's time zone. Time placeholders use 24-hour `H:i` and `H:i:s` output.
- Number formatting is owned by `EMAILMaker_Record_Model::getDecimalSettings()`. Stored module-wide settings take precedence; while `vtiger_emakertemplates_settings` is empty, rendering and numeric template functions use the current user's currency decimal count and separators.
- `getFieldDisplayValue()` delegates modern `text` fields to the field's `getDisplayValue()` (`Vtiger_Text_UIType` skips newline conversion for `isHtmlField()` fields such as `Users.signature`). Legacy user variables from `getUserValue()` keep their original values. Neither path removes HTML document wrappers.
- `getFieldValueUtils()` keeps the legacy encoded-br guard and converts textarea newlines through `Core_SimpleHtmlDom_Helper::convertNewlinesToHtml()`, which avoids extra breaks before literal or encoded paragraph tags. The private `EMAILContent::getFieldValue()` wrapper has no local caller.
- `getContent()` decodes entities on the combined subject/body and replaces `&nbsp;` with ordinary spaces. `handleRowbreak()` always runs; it only splits table cells at row-break tokens and is not a newline-to-br conversion. Spacing depends on paragraphs, breaks and CSS in the template.
- Validate formatting through both passes, modern and legacy signature variables, inline styles, encoded literal text, and the final ITS4YouEmails mailer body. Isolated method execution is not evidence of the HTML a configured workflow delivers.

# Product block management

- `EMAILMaker_ProductBlocks_View` is only a compatibility route adapter (`index.php?module=EMAILMaker&view=ProductBlocks`) for the Core Inventory Items Block manager (`Core_ProductBlocks_View`, also linked from Settings).
- Product-block templates are shared with PDFMaker and PDFMaker Pro in `df_inventoryitems_block` (`Core_InventoryItemsBlock_Model`). The obsolete `vtiger_emakertemplates_productbloc_tpl` storage is removed by `EMAILMaker_Install_Model::migrate()` and is not created on new installations.
- Global rows with an empty module are available to every supported inventory document module. Core installs two global starter templates only when the shared table is empty.

# Database lifecycle

- Template creation uses `vtiger_emakertemplates.templateid` AUTO_INCREMENT and the same connection's `getLastInsertID()` in `EMAILMaker_Record_Model::saveTemplate()`. Module record saves and XML imports delegate to it. Never use the removed `vtiger_emakertemplates_seq` sequence: migrations drop it and a recreated sequence can collide with existing IDs. Updates preserve the template ID.

- `EMAILMaker_Install_Model::migrate()` removes obsolete EMAIL Maker campaign/drip, mass-email, attachment/content, sequence, license/version, picklist, product-block and related-block tables that have no runtime owner. Related blocks and product blocks are owned by Core in `df_related_block` and `df_inventoryitems_block`.
- Keep `vtiger_emakertemplates_sent` and `vtiger_emakertemplates_emails` while the existing send/status flow still reads them.

# Display conditions

- `EMAILMaker_FilterRecordStructure_Model` takes blocks from `Core_FilterEditor_Model::getConditionBlocks()` for the source and referenced modules: ordinary blocks keep their order and `LBL_ITEM_DETAILS` is listed last. This changes only field ordering.

# Attachment images

- Company image URLs in `Record::getCompanyImages()` and `[site_URL]` expansion in `Edit` trim the base URL's trailing slash before appending a slash-prefixed path.

- Browser-visible user, contact, product, record and company images use `Core_Storage_Model::getAttachmentPublicUrl()` instead of exposing `vtiger_attachments.path`, so templates work with attachment storage outside the web directory.
- PDFMaker renders from resolved physical paths; do not replace those with browser URLs without validating the PDF renderer.

# Template detail icons

- `EMAILMaker_EMAILMaker_Model::GetDetailViewData()` and the permission-denied box take `Enable.png`, `Disable.png` and `denied.gif` through `vimage_path()` (`layouts/d1/skins/images/`), like PDFMaker.
- `layouts/d1/modules/EMAILMaker/unsubscribeinfo/info_en_us.tpl` is not referenced by any code and points at `layouts/vlayout/...` images that do not exist.

# Template authorization

- Self-defined label management is administrator-only, independently of template profile permissions. `CustomLabels::checkPermission()` protects the settings page; `IndexAjax_Action::checkPermission()` checks `SaveCustomLabel`, `SaveCustomLabelValues`, `deleteCustomLabel` and `DeleteCustomLabels` before dispatch, alongside the existing administrator check for `SaveProfilesPrivilegies`. The four label write modes cover both translation saves and single/bulk deletion.

- Template writes, including display-condition updates, are enforced in action `checkPermission()` methods, not only in list and edit views. Creating a template requires EMAILMaker editing permission; a selected module also requires module access. The target module is optional for both ordinary templates and themes. Updating requires edit access to the stored template through the existing owner/sharing rules as well as permission for the requested target module when selected.
- Deleting a theme requires the EMAILMaker `DELETE` profile permission, access through the existing owner/sharing rules, and a non-deleted `is_theme = 1` record. Only administrators may save EMAILMaker profile-permission settings.
- `EMAILMaker_EMAILMaker_Model::{isTemplateCreatable,isTemplateEditable,isThemeDeletable}()` own these action-level authorization decisions. Do not authorize an existing template from request-supplied module, owner, sharing, or theme fields.

# Template list and export queries

- `EMAILMaker_EMAILMaker_Model::{validateListSortColumn,validateListSortOrder}()` own the closed sort contract used by the template list and export. Module filters are bound values in `GetListviewData()`; selected-template export IDs are validated and bound by `EMAILMaker_Module_Model::fetchSelectedExportResult()`.

# PDF Maker templates of an e-mail template

- Links live in `df_template_rel` (`Core_TemplateRelation_Model`: module `EMAILMaker`, related_module `PDFMaker`, `sequence` = order). `EMAILMaker_PDFTemplate_Model` reads and writes them only through that model and owns the PDF-specific rules. The table is created by Core (`Core_CreateTables_Config` -> `Core_TemplateRelation_Model::createTables()`). `vtiger_crmentityrel` is not used.
- Available only while PDF Maker is active (`EMAILMaker_Module_Model::isPDFMakerInstalled()`) and `df_template_rel` exists; otherwise the edit field, detail row and preselection are hidden and stored links stay untouched (`SaveEMAILTemplate` saves only when the form sent `pdf_templates_sent`).
- Offered templates come from `PDFMaker_PDFMaker_Model::getAvailableTemplates()` (current user's permissions and active status; display conditions when a record is given). Saving keeps only offered templates of the e-mail template's module; deleted, inactive or forbidden ones are skipped silently everywhere.
- Edit: the `LBL_SENDING_OPTIONS` tab (`tabs/SendingOptions.tpl`, pane `#editTabSendingOptions`, shown for every non-theme template) holds automatic recipient rules followed by the PDF Maker templates (`#pdf_templates_select`, sortable through `vtUtils.makeSelect2ElementSortable()` into the hidden `;`-separated `pdf_templates`), `load_related_documents` and `folders_related_documents[]` (handled by `SaveEMAILTemplate` and `EMAILContent`; the detail view does not show them). `EMAILMaker_Edit_Js::loadPDFTemplates()` reloads the options from `action=PDFTemplates` and drops the chosen ones when the template's module changes. Detail: a "Sending options" block with the PDF Maker templates row (`PDF_TEMPLATE_DATA`).
- Send window: `EMAIL_PDF_TEMPLATES` (e-mail template id => offered PDF ids) is passed as `data-pdf-templates` on `#use_common_email_template`; `EMAILMaker_Actions_Js::registerPDFTemplatePreselection()` opens the PDF block and adds them for the chosen (also the default) template, replaces them when another template is chosen and leaves a PDF choice passed in from PDF Maker (`data-pdf-explicit`) alone. Language, merging and sending are unchanged (`pdftemplateid`).
- Deleting an e-mail template (`DeleteAjax`, `Delete`, `MassDelete`, `Module::deleteRecord()`/`deleteAllRecords()`) deletes its rows. PDF Maker does not remove links of a deleted PDF template; they are skipped when read (`Core_TemplateRelation_Model::deleteByRelated()` exists but is not called).
- The labels of this feature (`LBL_SENDING_OPTIONS`, `LBL_PDF_TEMPLATES`, `LBL_PDF_TEMPLATES_HINT`, `LBL_SELECT_PDF_TEMPLATES`) exist in every locale alongside the complete `en_us` module key baseline. Generic language fallback still belongs to `Vtiger_Language_Handler::getTranslatedString()`.

# Automatic template recipients

- EMAILMaker_TemplateRecipient_Model owns allowed source choices, rule validation, permission checks and record-specific address resolution. Core_TemplateRecipient_Model owns df_template_recipients; EMAILMaker uses module=EMAILMaker and ordered cc/bcc rules. Field values encode reference-field:target-module:email-field, so two references to the same module remain distinct. Only visible email/reference fields and accessible records are resolved. Active group members use Users::getAccessibleGroupUsers(), including nested groups and role membership.
- SendingOptions.tpl and RecipientRow.tpl edit rules; SaveEMAILTemplate saves only when template_recipients_sent is present. Edit.js reloads choices and clears rows after a confirmed module change. Detail displays sending options independently of PDF Maker. Every template deletion entry point removes recipient rules.
- IndexAjax supplies template_recipient|rule-id|EMAILMaker choices for offered templates. EMAILMakerActions.js replaces only its automatic options when the template changes. TemplateRecipient::getSelectedRecordRecipients() resolves the still-selected rules separately for every source record and rechecks template availability; ITS4YouEmails_TemplateRecipient_Model creates ordinary editable recipient entries; removed choices are never reintroduced during sending. Sender rules use the composer default From address and MassEdit.js follows later From changes while the source remains selected; suppressed duplicates keep their dynamic tracking.
- Validate PHP syntax, JavaScript syntax/class names, Smarty rendering, locale key parity, save/reopen, relation permissions, empty/invalid addresses, nested active group membership, template switching, manual removal, From changes and per-record mass sending. ScriptsValidator is the existing optional ITS4You route when that extension is available.
- Focused syntax checks: `php -l modules/EMAILMaker/models/TemplateRecipient.php`, `php -l modules/Core/models/TemplateRecipient.php`, `node --check layouts/d1/modules/EMAILMaker/resources/Edit.js`, and `node --check layouts/d1/modules/EMAILMaker/resources/EMAILMakerActions.js`.
- Saving preserves submitted existing rules whose source is no longer offered to the editor; new unavailable sources remain rejected. Removing the row explicitly removes the rule. Related Users records use Users storage and active/access checks instead of CRM entity existence checks. Rule-row indices remain unique after row deletion and controller reinitialization.
- getSelectedRecordRecipients() loads the template and its ordered rules once per call, lazily after record access/template availability checks. Record permissions and display conditions are evaluated independently for every source; options remain cached only on the resolver instance. The ordered result retains duplicate source occurrences. Single-record getSelectedAddresses() preserves its existing contract. getPreselection() retrieves its one source record at most once after the first offered rule.
- Instantiate EMAILMaker_TemplateRecipient_Model through getInstance(): self. Each call returns a fresh model; resolver option caches remain local to that instance.

# Webservice model (AI Connector / MCP)

- `models/Webservice.php` (`EMAILMaker_Webservice_Model`) serves the core template operations with `maker=email` (`include/Webservices/Template.php`): `getTemplateVariables()`, `createTemplate()` (`email_template_create`), `getTemplate()`, `updateTemplate()`, `restoreTemplate()`; shapes and messages are shared with `PDFMaker_Webservice_Model` through the `Core_Template*` helpers.
- Authorization from stored state: module privilege of EMAILMaker, `isTemplateCreatable($module)` for create, `returnTemplatePermissionsData($module, $id)['detail']` for get, `isTemplateEditable($id)` for update/restore, `DetailView` on the template module. Only the owner or an administrator changes sharing.
- Create writes `vtiger_emakertemplates` through `EMAILMaker_Record_Model::saveTemplate()` (owner = current user, never a theme, list view off), `saveUserStatus()` (detail-view default and active for the current user, list-view default and order kept on update), `saveSharing()` and `AddLinks()`. It never writes the global decimal settings, ignored picklist values, default From, display conditions or PDF links.
- Themes (`is_theme = 1`) are reported as not found. Templates without a module use only the general, company, user, date and recipient variables. `templatename` holds 100 characters.
- Restore writes back `templatename`, `description`, `subject`, `body`, `category`; module, owner and sharing stay.

# Amount currency rendering

- `EMAILContent::replaceFieldsToContent()` passes the exact primary, related or recipient record to `getFieldDisplayValue()`. Uitype 35 uses `Core_AmountCurrency_Model` before generic numeric formatting: retain EMAILMaker decimal settings, add the symbol from `<field>_currency_id`, and never apply the inventory or user currency rate.
- The rendering pass obtains both field values and their source record from one `Vtiger_RecordStructure_Model`; do not reload that record separately for currency metadata. The structure's empty-record path still renders blank field values.

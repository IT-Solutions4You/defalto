<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Ownership

- ITS4YouEmails owns Emails records, composing, delivery, attachments and open/click tracking. EMAILMaker owns template rendering and MailManager owns IMAP mailboxes (see `modules/EMAILMaker/MODULE.md`); MailManager reply, reply all and forward are composed and sent here.
- `ITS4YouEmails_Record_Model` prepares content and delivers; `ITS4YouEmails_Mailer_Model` extends PHPMailer. Schema/setup belongs to `ITS4YouEmails_Install_Model`; the root module class declares the install/update version.

# List view

- `ITS4YouEmails_List_View::preProcess()` registers the Emails webservice entity and delegates to `Vtiger_List_View`. The shared controller prepares filter state and paging data for the standard list template. The list filter expects an array even when no filters are applied; an absent value can stop JavaScript before it registers selection and pagination.
- Check page navigation and the header checkbox followed by Select All with both an unfiltered and a filtered list.

# Email composition and delivery

- ComposeEmail decodes framework-encoded record names once before constructing ordinary recipient labels. Keep JSON encoding and Select2 text escaping intact; never decode whole composer HTML or repeatedly decode stored record content.
- Attachment-size validation uses Vtiger_Util_Helper::getMaxUploadSizeInBytes(), including legacy configurations stored in bytes.

- `retrieveContent()` resolves EMAILMaker recipient content (when EMAILMaker is active), then assigns the processed HTML body and a separate plain-text `AltBody` to the mailer.
- Record action rules (`Core_RecordActionPermission_Model::ACTION_EMAIL_SEND`): `ComposeEmail::checkSendableRecords()` refuses composing when every source record is denied; `MassSaveAjax::getSendableRecords()` drops denied source records (ids that are not records, e.g. 0, stay) before the addresses are collected and throws the reason when none is left; when every source record is denied nothing is saved and the result shows the reason. With PDF templates `saveEmails()` asks `isPdfAttachmentPermitted()` for the related record of each email: a record whose PDF export is denied gets its email without `pdf_template_ids` (no PDF) and is listed in `PDF_SKIPPED_MESSAGE`; `retrievePDFTemplates()` offers no PDF when the export of every source record is denied (`RECORD_ACTION_PDF_SKIPPED_MESSAGE`). Skipped records (`$skippedRecords`) are shown in the compose form and the send result. Workflow emails do not pass through these views.
- `getSubjectForMode()` owns reply and forward subject prefixes for stored Emails and MailManager messages. It recognizes reply prefixes `Re`, `Aw`, `Odp`, `Sv` and forward prefixes `Fwd`, `Fw`, `Tr` (case-insensitive, optional whitespace), preserves an existing prefix, and otherwise adds `Re: ` or `Fwd: `.
- `Record::getSignature()` returns the stored user signature decoded and whole (no body extraction); the workflow email task's signature option appends it after workflow substitution. `IndexAjax::getUserSignature()` separately returns the current user's decoded signature for `resources/MassEdit.js` to insert into CKEditor. Both bypass workflow HTML field normalization.
- `getProcessedBody()` decodes, merges variables, sanitizes event attributes, removes scripts, converts tracking URLs and CSS, then appends branding/tracking markup. It does not apply blanket `nl2br()`. Decoding also happens in `getBody()`, EMAILMaker and workflow preparation; do not add another decoding pass without checking encoded literal text.
- The non-membership branding link uses `Core_Redirect_Model::getRedirectUrl('Web', true)`. It must remain absolute because recipients open it outside the CRM, but the final Defalto destination stays owned by Core Redirect.
- For records with source `WF`, `getProcessedBody()` calls `Core_SimpleHtmlDom_Helper::convertParagraphBreaks()` after variable/CSS conversion and before branding/tracking. It removes br runs adjacent to paragraphs (after signature insertion and recipient template expansion); newline conversion alone cannot. Other sources keep their spacing. Signature HTML and document wrappers stay intact, and signatures are not deduplicated.
- `convertCssToInline()` and `InStyle::convert()` match `<style[^>]+>`, so bare `<style>...</style>` is not inlined while `<style type="text/css">...</style>` is. InStyle uses only the first matched style block and can apply fragment selectors globally; inspect actual output for margin/line-height rules and conflicting inline styles.
- `getProcessedAltBody()` preserves UTF-8 characters without ASCII transliteration; `ITS4YouEmails_Mailer_Model::CharSet` declares UTF-8 for MIME output. It replaces only `<p>`, `<br>` and `<br />` with newlines before stripping tags, so its spacing differs from the HTML part. Diagnose the MIME part actually displayed.
- Validate automatic signature appending, composer insertion, both EMAILMaker passes, final HTML, plain alternative and CSS variants. Never send diagnostic mail without authorization; an isolated harness with fixture data and a stubbed database can exercise the transformations.

# SMTP and send flags

- `ITS4YouEmails_Mailer_Model::setSMTP()` uses XOAUTH2 for any `Core_Auth_Model` provider (Google, Microsoft) when a refresh token is stored; the provider comes from `Core_Auth_Model::getProviderNameByServer()`. Microsoft 365 outgoing server: `tls://smtp.office365.com:587`.
- Runtime send flags are set with `set()`, never saved, and absent by default: `skip_save_email_to_sent_folder` skips the IMAP append to the Basic MailManager Sent folder (`saveEmailToSentFolder()`); `skip_in_reply_to` (`isInReplyToSkipped()`) skips `retrieveInReplyTo()` because the caller (MailManager Pro replies) sets `In-Reply-To`/`References` itself; `skip_smtp_retrieval` (`isSMTPRetrievalSkipped()`) keeps the SMTP server the caller set with `getMailer()->setSMTP()` (MailManager Pro shared mailboxes) instead of `retrieveSMTP()`.

# MailManager integration

- `MassEdit.js` `replyEmail()`/`replyAllEmail()`/`forwardEmail()` accept an optional `parentFolder` (the IMAP folder). `ComposeEmail::retrieveEmailInfoFromMailManager()` sets it on `MailManager_Message_Model` and `Utils::getMailManagerAttachments()` filters by `mfolder`, because IMAP UIDs are unique only per folder. Requires the `mfolder` column of `vtiger_mailmanager_mailattachments` (created by `MailManager_Install_Model`).

# Tracking

- `ITS4YouEmails_Tracker_Handler` counts opens and clicks also for mail without a related record (`parentId` 0, for example an address unknown to the CRM, e.g. from Mail Manager Pro); `its4you_emails_access.record_id` is then 0. `isEmailOpenedRecently()` ("opened within the last hour") checks the same `record_id` that `saveAccess()` writes.

# Attachment storage

- Related attachments and Documents are resolved through `Core_Storage_Model::getAttachmentFilePath()` before PHPMailer reads them. This supports legacy relative paths and configured absolute storage paths without prepending the application root twice.
- `MassSaveAjax` treats submitted attachment metadata as untrusted. Existing files are resolved again by attachment ID through `ITS4YouEmails_Attachment_Model`; access requires DetailView permission on a related CRM record or ownership of the MailManager attachment. Submitted Document IDs require Documents DetailView permission. Never restore request-provided attachment paths, stored names or MIME types as filesystem input.
- Embedded images keep their physical resolved path when attached to the outgoing message. Browser-visible template images must use the public attachment endpoint supplied by Core.

# Composer document selection

- `layouts/d1/modules/ITS4YouEmails/resources/MassEdit.js` owns the compose dialog's attachment UI; its record-document and CRM-document pickers are nested popups inside the compose modal.
- Open them through `app.helper.showPopup()` so the shared modal helper places the popup and backdrop above the composer, and keep `modal-open` on `body` while the compose modal remains visible after a picker closes.

# Template copy recipients

- ComposeEmail resolves selected EMAILMaker recipient-rule tokens through EMAILMaker_TemplateRecipient_Model after collecting ordinary fields. Record_Model::isRecipientGroupingRequired() prevents merging source records when automatic copies are selected; ordinary grouping is preserved otherwise. Resolution is limited to allowed records and currently available templates.
- The composer keeps ordinary editable recipient data for each source; MassEdit.js updates automatic sender entries when From changes, retaining tracking while a duplicate is suppressed and preserving shared fixed/manual addresses; explicit removal disables the sender rule. There is no rule reapplication in MassSaveAjax.
- MassSaveAjax calls Record::setCopyRecipients() after assigning each outgoing To address. It sets both Cc/Bcc values and IDs on every message, including empty copies, and applies case-insensitive To > Cc > Bcc precedence. This prevents copies leaking into the next source record.
- TEMPLATE_SENDER_RECIPIENTS tracks key, owns and present per source/type. Suppression by To/another copy retains the rule; only an owned entry is removed on From changes, and removal of a previously visible entry disables tracking. EMAILMaker recipient processing is optional when that module is inactive.
- ITS4YouEmails_TemplateRecipient_Model::getComposerData() owns the adaptation from resolved EMAILMaker recipients to the composer arrays (emails, labels, info, names, senders). It returns one named result without mutating caller arrays. ComposeEmail assigns that result; EMAILMaker does not construct composer-specific address IDs or hidden-field structures.
- Instantiate ITS4YouEmails_TemplateRecipient_Model through getInstance(): self. Each call returns a fresh model; resolver option caches remain local to that instance.

# Webservice operations (AI Connector / MCP)

- `ITS4YouEmails_Webservice_Model` owns the core operations `email_options`, `email_prepare` and `email_send` (`include/Webservices/Email.php`); the handlers resolve the record through `Core_Webservice_Helper::getRecordInfo()` (DetailView) and add `record`/`module` to the result.
- Sending permission: ITS4YouEmails active, `isPermitted('ITS4YouEmails', 'CreateView')` and no `ACTION_EMAIL_SEND` deny rule for the record (the rule reason is returned as `ACCESS_DENIED`). `email_options.can_send` reports the same decision.
- Recipients: viewable e-mail fields of the record and of referenced Contacts, Organizations, Leads and Vendors the user may view (viewable reference field, DetailView); records with `emailoptout` are skipped. Ids use the composer format `crmid|address|module`; typed addresses become `email|address|`.
- EMAIL Maker: `checkPermissions('DETAIL')` and `getAvailableTemplatesArray($module, false, $recordId, false, true)`; only listed templates are accepted. `EMAILMaker_EMAILContent_Model` keeps static state, so each request renders a template once: `email_prepare` with the optional recipient, `email_send` with `getContent(false)` so recipient placeholders are filled per recipient by `retrieveContent()` while sending. Template documents the user may view are related to each e-mail.
- `email_send` follows `MassSaveAjax::saveEmails()`: one clean ITS4YouEmails record per To recipient with the same sending id, sender = current user `email1` (also reply-to), `related_to` = source record, `setCopyRecipients()` for Cc, `email_template_*`/`pdf_template_*` (PDF ids `;`-separated, checked through `PDFMaker_Webservice_Model::getTemplates()`), `save()`, `savePDF()`, relations to the source record, the recipient and Cc records, then `ITS4YouEmails_Utils_Helper::sendEmails()`. `send()` stores failures in `email_flag`/`result` instead of throwing, so the result is read back per e-mail. The user language changed by PDF rendering is restored afterwards.
- Known limits shared with the compose window: every To recipient gets its own e-mail carrying the full Cc list (Cc addresses receive one copy per To recipient); all e-mails and their PDFs are saved before `sendEmails()`, so an exception while rendering a later PDF leaves the earlier e-mails saved but unsent (`SAVED`). Only template attachments that are Documents are related; EMAIL Maker comment attachments are not attached.

# Sent PDF e-mails

- `ITS4YouEmails_Module_Model::hasSentPdfEmail()` tells whether a non-deleted Emails record related to a record (`related_to`) was sent (`email_flag` SENT) with PDF Maker templates (`pdf_template_ids`). Compose, mass sending and the workflow e-mail task all store the PDF templates there. The Api module uses it so a portal payment confirmation does not attach an invoice already e-mailed with a PDF.

<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Emails

Recipient names in the compose window display accented letters correctly, including when an email template is selected.

The Emails module composes and sends CRM email, supports EMAILMaker templates, related records, file attachments and embedded images. Reply, Reply all and Forward in Mail Manager open the same composer.

Outgoing emails preserve accented and other Unicode characters in their plain-text alternative as well as their HTML body. Recipients using plain-text email readers and previews can read the original text, including Slovak diacritics.

When membership branding is included in an outgoing email, its Defalto link first opens the public CRM redirect endpoint and then the centrally configured Defalto website.

When replying, the composer adds `Re: ` only when the subject does not already contain a recognized reply prefix. When forwarding, it adds `Fwd: ` unless a recognized forward prefix is already present.

# Browsing and selecting emails

Use the arrows above the list to move between pages. The checkbox in the column header selects the emails on the current page. To select every email that matches the current filters, click the Select All link that appears above the list.

# Attachments

Use the attachment menu in the composer to select a file from all CRM Documents or from Documents related to the current record. The document picker opens above the composer; select the required documents and confirm the selection to attach them without leaving the email.

When an existing attachment is reused in a reply or forwarded message, the server verifies that you can still access its related CRM record or that the attachment belongs to your Mail Manager mailbox. If access has been removed, the email is not sent with that attachment.

Physical attachment storage may be configured outside the public web directory. Email sending resolves both older relative paths and newer absolute paths automatically. Administrators must include the configured attachment directory in backups.

# Restricted email sending

If sending emails is restricted for a record (for example while it waits for approval), composing from that record shows the reason. When several records are selected, restricted records are left out and the email is sent for the others; the compose window and the result tell you which records were skipped and why. If PDF export is restricted for a record, its email is sent without the PDF attachment and the compose window and the result tell you which records got no PDF and why; when PDF export is restricted for every selected record, no PDF template is offered.

## Copies from email templates

When an EMAILMaker template has automatic recipients, the compose window shows Cc and Bcc separately for each source record. Select a record to review or change its addresses before sending. Removed recipients stay removed. An automatic sender copy follows changes to **From** while the automatic address remains selected. Duplicate copies are removed before each message is saved; **To** takes precedence over **Cc**, and **Cc** over **Bcc**. A record without copies does not inherit copies from a preceding record.

When the sender address already appears in **To** or another copy, it is shown only once. Choosing a different **From** address updates the automatic sender copy again. Copies also added manually or through a fixed source remain unchanged.

# Defalto AI Connector

The Defalto AI Connector can prepare and send emails about a record for you. It offers the email addresses of the record and of the contacts, organizations, leads, and vendors it refers to that you are allowed to see; contacts that opted out of emails are not offered. You can also type another address. EMAILMaker templates and PDF attachments from PDF Maker are available when you may use them. Each recipient gets a separate email, saved in Emails and related to the record, exactly like an email sent from the compose window. Sending follows your permissions and the record's email restrictions.

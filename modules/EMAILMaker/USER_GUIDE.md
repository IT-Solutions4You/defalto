# Email templates

All supported languages include the labels available in the English version. Existing translations are retained; labels without a translation use the English text.

Saving a new, duplicated or imported template creates a separate template record. Saving changes to an existing template keeps its identity and related settings.

EMAILMaker templates can include record fields and can use display conditions to control when configured content is shown.

Selecting a module is optional. Leave **Module** unselected for a template without a specific record module; select a module when you need its record fields. The usual template editing and sharing permissions still apply.

When composing an e-mail, type at least three characters in the **To**, **Cc**, or **Bcc** field to find matching users and CRM records by name or e-mail address. Recipient names display with normal accented characters and without formatting tags.

The template list supports sorting by its displayed sortable columns. Template exports preserve supported list sorting and filters; exporting selected templates includes only valid selected template records.

Current date and time variables in a template use the time zone of the user generating the e-mail. The `##HH:II##` and `##HH:II:SS##` variables display time in 24-hour format.

Only users with the configured EMAILMaker editing permission and access to a template through its owner or sharing settings can create or change templates. Theme deletion follows the corresponding delete permission. EMAILMaker profile permissions can be changed only by an administrator.

Amounts and other numeric fields use the decimal count and separators configured in the template's **Settings** tab. Before these shared settings are saved for the first time, EMAILMaker uses the current user's currency formatting preferences.

In the **Display conditions** section of a template (**Edit Conditions**), the main record blocks are listed first and the **Item Details** fields of an inventory document are listed last. Select the field, comparison and value required by the template rule.

# Self-defined labels

Administrators can open **EMAIL Maker → Settings → Self-defined labels** to add reusable labels and their language-specific values. Only administrators can save labels or translations, delete a single label, or delete multiple selected labels. EMAILMaker template editing permission does not grant access to these administrative changes.

# Product block templates

Open **Product block templates** (Settings, Inventory section) to manage reusable Inventory Item layouts. Choose the inventory document module, then create or edit a block and select the columns it should contain. The same templates are available in EMAILMaker, PDFMaker, and PDFMaker Pro. A new empty installation includes basic and detailed starter layouts.

# Attachment images

Company images and images in starter templates use consistent CRM addresses whether the configured CRM URL ends with a slash or not.

Images inserted from CRM records remain available when the physical attachment directory is outside the public web directory. Templates reference them through the CRM attachment endpoint instead of exposing the server filesystem path.

# Sending options and PDF attachments

The **Sending options** tab of a template holds what is sent together with the e-mail: the **PDF Maker templates** (only when PDF Maker is installed and active), **Related documents load** and **Related documents by folders** (the folders the related documents are taken from).

To bring PDF documents along with an e-mail template:

1. Open the e-mail template for editing. On the **Sending options** tab choose one or more **PDF Maker templates** of the template's module (only active templates you may use are offered). Drag them to set their order. Changing the template's module clears the choice.
2. Save. The template detail lists them in the **Sending options** block.
3. When you send an e-mail from a record and choose this template (or it is your default), the PDF selection opens with these PDFs already selected. You can remove them, add others, pick the PDF language or merge them into one file as before.

Notes:

- A PDF template that was deleted, switched off or that you are not allowed to use is skipped; the e-mail is still sent.
- Choosing another e-mail template replaces the PDFs the previous one brought; PDFs you added yourself stay.
- When you start the e-mail from PDF Maker with chosen PDFs, that choice is kept.
- When PDF Maker is not active, the PDF field and the preselection are not shown.

# Restricted email sending

If sending emails is restricted for a record (for example while it waits for approval), the **Send Email** button in its detail is disabled with a lock; hover over it to see the reason.

# Automatic Cc and Bcc

Open an email template and select **Sending options → Automatic recipients**. Add one row per recipient, choose **Cc** or **Bcc**, then choose a source: an email field of the record or a directly referenced record, the record owner, the sender, a specific CRM user, or a group. Rows are saved in their displayed order. Changing the template module clears the recipient rows so you can select sources for the new module. The template detail also shows these settings, even without PDF Maker.

Selecting the template preselects its recipient sources. The next compose window displays resolved addresses and lets you add or remove them. In mass sending, each record has its own recipients; use the record selector to inspect them. Blank, invalid and unavailable addresses are skipped. Groups include active users from nested groups and configured role membership. If a record is assigned to a group, its active members receive the copy.

The sender source follows the selected **From** address. Removing its automatic address prevents it from being added again when you change the sender. Before saving each outgoing message, duplicate addresses are removed with **To**, then **Cc**, then **Bcc** taking precedence. A template with no automatic recipients retains the usual recipient selection workflow.

Existing recipient rows remain saved when your permissions no longer allow selecting their source. They show **Access denied** and can be removed explicitly. A sender copy temporarily omitted because its address is already in **To** or another copy follows later changes to **From**. An address also selected through another source stays in place.
## Amounts with their own currency

Insert a payment's **Amount** field like any other template field. Amount fields with their own currency display the saved amount with that currency's symbol, including USD **$**, using the template's number formatting settings. The sender's currency does not convert the amount. Related-record amount fields use the related record's currency.

# Defalto AI Connector

The Defalto AI Connector can show the variables of a module and create, read, change and restore e-mail templates. It follows the same EMAILMaker editing permissions and template sharing as the CRM; only the owner of a template or an administrator can change its sharing. Scripts and other unsafe HTML are removed before saving, and variables that the module does not know are refused unless you confirm them. Before every change the previous version is backed up, so you can ask the assistant to restore it. Templates created by the assistant are owned by you and appear in the normal template list.

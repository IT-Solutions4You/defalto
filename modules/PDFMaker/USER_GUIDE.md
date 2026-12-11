# PDF Maker

PDF Maker generates PDF documents from CRM templates and can include images from users, contacts, products, and related records. These images remain available when attachment storage is configured outside the public web directory. Image-selection dialogs display files through the CRM attachment endpoint.

PDF downloads and previews follow the CRM record permissions. A user can generate a PDF only for a record they are allowed to view.

If PDF export of a record is restricted (for example while the record waits for approval), the **Export to PDF** button is disabled with a lock; hover over it to see the reason. A download or preview of that record shows the reason instead of a PDF.

PDF Maker follows the language selected in Defalto. All languages included with the application provide the complete PDF Maker interface, including its Settings pages, template editor, installation messages, confirmations, and validation notices.

Only users whose profile allows PDF Maker editing can save changes to templates. Template previews display the document layout in an isolated frame, so embedded scripts are not run in the CRM interface.

## Templates for the customer portal

In the template editor, open the **Settings** tab and select **Customer portal** to let customers download PDFs from this template in the customer portal (for example their invoices or quotes). Templates without this option are never offered in the portal, so keep it off for internal templates that show margins, notes or other data customers should not see. A module offers PDF download in the portal only when its template has this option; the free PDF Maker has one template per module, so if a module ever has more templates (also deleted ones), the portal offers no PDF for it rather than risk sending an internal one.

## Product block templates

Open **Product block templates** (Settings, Inventory section) to manage reusable Inventory Item layouts. Choose the inventory document module, then create or edit a block and select the columns it should contain. PDFMaker, PDFMaker Pro, and EMAILMaker use the same templates. A new empty installation includes basic and detailed starter layouts.

## CRM links

Company logos in the template editor and relative images in generated PDFs use correctly formed CRM URLs with or without a trailing slash.
## Amounts with their own currency

Amount fields with their own currency show the saved amount and its currency symbol in generated PDFs. For example, a USD payment amount displays **$** even when your user currency is EUR. PDF template decimal places and separators still apply. The same rule applies to amount fields from related records.

## Defalto AI Connector

The Defalto AI Connector can list the PDF template available for a record and save a generated PDF as a Document related to the record. It uses the active CRM languages and follows the same record, PDF export, and Documents permissions as the CRM.

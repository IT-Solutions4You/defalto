# Api changelog

## 1.0 - 2026-12-01

- New API for the customer portal: secure sign-in of portal contacts with expiring sessions and protection against password guessing.
- Customers see only their own records and the fields enabled in Settings → Customer Portal; records of other customers are never returned.
- Customers can list, view, create and edit records where the portal settings allow it, read and add comments, view their profile and change their password.
- Portal calls run under a dedicated non-administrator CRM user, so the portal is also limited by its CRM profile.
- Customers can attach files to their comments; the size, number and types of files follow the limits in Settings → Customer Portal.
- The portal offers PDF download only for modules with a PDF Maker template marked for the customer portal.
- Czech is recognised both by the standard code cs and by the Defalto code cz.
- Error messages are shown in the customer's language, and form errors list all invalid fields at once.
- The recent changes on the portal home page list only the customer's own records, not the shared FAQ, product and service catalog.
- Settings → Customer Portal is shown again in the Settings menu (Configuration) while the API is enabled.
- Customers can choose a related record, such as the product of a ticket, in forms of the portal; only records of portal modules they may see are offered.
- The portal home page shows open tickets, unpaid invoices, active projects and the most recently changed records.
- Comments are shown oldest first with their attachments; the profile shows which contact details customers may change.
- Customers can reset a forgotten password with a one-time link sent by e-mail.
- Customers can download document files, comment attachments and PDFs of invoices and quotes, see related records of a record, change their contact details and see the payment state of their invoices.
- Required choice lists of new records are preselected (for example the status of a new ticket), and texts with characters such as < and > are shown exactly as entered.
- Password reset links are sent only to the e-mail address stored in the CRM, and the reply no longer reveals whether an account exists.
- Limits against password guessing count each customer separately behind the portal server, and reset requests no longer block sign-in.
- Forms offer only fields that can really be saved, and choice lists in the profile show their values.
- Downloaded files that could run in a browser are always offered as plain downloads.
- Names of referenced records that belong to other customers or to internal records are no longer shown in the portal.
- Customers can download PDFs only when the module's PDF template is the one marked for the customer portal.
- Invalid form values are reported at the field even when they are too long or of a wrong type, and recent changes on the portal home page show the date in the portal's time zone.
- Password reset e-mails are sent with the sender of the outgoing mail server settings.

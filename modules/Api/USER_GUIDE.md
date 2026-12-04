# API

The API lets other applications work with Defalto securely. Its first client is the new customer portal: customers sign in with their portal e-mail and password and see only their own tickets, invoices, documents and other records you enable for the portal.

## What the administrator sets up

1. Open Settings → Configuration → Customer Portal (the menu item is shown while the Api module is enabled) and press **Create or update portal user**: the CRM creates the user `portal-api` with its own role and profile (permissions for the saved portal modules, no deleting) and selects it. You can also select your own normal (non-administrator) user under **Portal API user**. Until a valid user is selected, the API refuses portal calls. An administrator cannot be used.
2. Save the visible modules first and create the portal user afterwards, so its profile allows them. After you enable more modules or allow creating or editing, press **Create or update portal user** again: the profile of `portal-api` is updated. Configure CRM record sharing so the account can access the required customer records; Settings → Customer Portal warns about portal modules whose records are private.
3. In Settings → Customer Portal choose the visible modules, their fields, which fields customers may edit, and whether customers may create or edit records in each module.
4. Enable portal access on the contacts who should sign in.

## How customers are protected

- Every customer sees only records related to their own contact, or in the mode "all records" also records of their organization. FAQ articles are shown only when published.
- Customers can change only the fields you mark as editable. Owner, portal access and relation fields can never be changed from the portal. An editable field that points to another record (for example the product of a ticket) lets the customer choose from the records of that module they can see in the portal; it is offered only when the referenced module is shown in the portal.
- Passwords are stored securely and older stored passwords are upgraded automatically at the next sign-in.
- After several wrong passwords the sign-in is blocked for a while, also when the attempts come from different places.
- Customers cannot change their e-mail address in the portal, because it is their portal user name.
- Comments cannot be added to FAQ articles or to products and services shown to all customers, so customers never see each other's comments.
- When you disable portal access on a contact or the support period ends, the customer is signed out at the next action.
- If two active portal contacts share the same e-mail address, sign-in with that address is refused until one of them is changed.

## Attachments and PDF documents

- Customers can attach files to comments in the portal. In Settings → Customer Portal, under **Files uploaded from the portal**, set the maximum file size, the maximum number of files at once and the allowed file types. The CRM checks these limits for every upload, whatever the portal application allows; the size can never exceed the CRM upload limit and file types blocked in the CRM are never accepted.
- Customers can download PDFs only for modules that have a PDF Maker template with the option **Customer portal**. Keep the option off for internal templates.

## Forgotten passwords

Customers who forgot their password can ask for a link on the sign-in page. The CRM sends it to the portal e-mail address only when it belongs to one active portal contact; the link opens the portal address from the CRM configuration ($PORTAL_URL, shown in Settings → Customer Portal), is valid for 60 minutes and works once. After the new password is set, the customer is signed out everywhere. The e-mail is sent from the support address of the CRM configuration, so check that outgoing e-mail works.

## Tips

- New tickets from the portal are assigned to the default assignee from the portal settings and linked to the customer and their organization.
- Sign-in sessions end after 8 hours without activity and after 30 days at the latest. Your administrator can change these limits in the configuration file.

## Web server

On servers managed by ISPConfig (nginx), add an nginx directive for `modules/Api/endpoint.php` that turns off `fastcgi_intercept_errors`; otherwise error messages of the API (wrong password, invalid form values, expired session) reach the portal as an error page instead of a readable message. Behind the portal server, list its IP address in `$api_config['trusted_proxies']` in `config_override.php`, so the protection against password guessing counts each customer separately.


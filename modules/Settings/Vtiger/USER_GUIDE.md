# CRM Settings

## Settings guides

- [Login History](../LoginHistory/USER_GUIDE.md)
- [Picklist Dependency](../PickListDependency/USER_GUIDE.md)
- [Opportunity to Project Mapping](../Potentials/USER_GUIDE.md)
- [My Tags](../Tags/USER_GUIDE.md)
- [Mail Converter](../MailConverter/USER_GUIDE.md)
- [AI Chat Bot availability and setup](../../Core/USER_GUIDE.md#ai-setup)

## Outgoing Server

Administrators configure the shared outgoing email connection in **Settings → Configuration → Outgoing Server**. Open **Edit**, choose the server type, and enter the SMTP server, username, sender email address and authentication details supplied by your mail administrator. For an OAuth connection, complete the provider-specific client and authorization fields offered by the form.

Click **Save**. Saving attempts to send a real test email to the current administrator's email address before storing the settings. An SMTP error is shown if the test fails; correct the connection details and try again. A successful send does not by itself prove inbox delivery, so check the test mailbox too.

**Reset to Default** restores the installation's configured defaults. If no default connection is configured, it removes the shared outgoing server configuration. Confirm the intended defaults before using this action. This screen configures outgoing mail; incoming mailboxes and Mail Converter are configured separately.

## Terms and Conditions: default text

Administrators set document defaults in **Settings → Inventory → Terms and Conditions**.

1. Select the document module, such as **Quotes**, **Sales Orders**, **Purchase Orders** or **Invoices**, from the module selector. The choices follow the inventory modules available in your installation.
2. Enter the required default terms in the text area and click **Save**.
3. Switch to another module and back to confirm that its own text is retained. Save your changes before switching modules.
4. Open a new document in the selected module and review its **Terms and Conditions** field. Adjust the text on that document when a particular agreement needs different wording.

The default is stored separately for each module. Changing it does not rewrite terms already saved on existing documents. A document copied or converted from another record may carry that source record's terms; review the resulting text before saving.

## Company details

Administrators maintain the company name, contact and bank information, description and the logo shown throughout the CRM in Settings, under Company Details.

### Company logo

- Upload a JPEG, PNG or GIF image no larger than the maximum upload size configured in the CRM and no bigger than 5000 x 5000 pixels.
- The file extension must match the image's real format. For example, a PNG renamed to `.jpg` is rejected with an explanation.
- If an upload is not accepted, the form stays open and an error notification gives the reason.
- To replace the logo, choose a new image and save the company details.
- To remove the logo, edit the company details, click the remove button on the logo preview and save. The button appears only for a custom logo.
- Without a custom logo, the CRM shows the default Defalto logo.

## Summary widgets

The configuration editor shows the maximum upload size in MB, including when the existing configuration stores the limit in bytes.

Administrators can arrange the summary widgets shown on each module's record detail pages in Settings, under Widget editor in the Module Manager section. Widgets sit in a left or right column and can be reordered, disabled or, for custom list widgets, removed.

Administrators can open **Settings → Module Manager → Link Settings** directly. Choose a module to see its registered Detail and List actions. Link Settings is a standalone editor, alongside Widget editor, and is no longer a Layout Editor tab. Changing the module refreshes the action list while keeping the editor open.

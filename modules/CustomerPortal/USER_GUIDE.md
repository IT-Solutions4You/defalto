# Customer Portal

Customer Portal provides permitted customers with access to CRM records, profile images, documents, and comment attachments. Files continue to download when attachment storage is configured outside the public web directory. Access remains controlled by the portal API and CRM permissions.

Customers can download only documents related to records available in their portal. Comment attachments are available only from public comments on records that the customer can access; private comments and files belonging to other customers remain unavailable.

Customers can edit only records that are available to their portal contact or organization. Attempts to update another customer's ticket, quote, asset, or other supported record are rejected.

Record lists and exports support equality filters joined with `AND`. Text values containing apostrophes are handled normally. Invalid filter structures, unsafe values, and unsupported condition operators are rejected without exposing records outside the signed-in customer's permitted contact or account relationships.

In Settings → Customer Portal, the section **Files uploaded from the portal** sets the largest file size, the largest number of files at once and the allowed file types (extensions separated by commas) for files customers upload in the portal, for example comment attachments. The size cannot exceed the CRM upload limit, and file types blocked in the CRM are never allowed.

In Settings → Customer Portal, **Portal API user** selects the CRM user every portal request runs as. The portal does not work until it is set; a warning says so. **Create or update portal user** creates a ready user `portal-api` with the role "Customer Portal API" and the profile "Customer Portal" and selects it; pressing it again does not create a second user. The profile allows the portal modules enabled at that moment; when you enable more modules later, allow them in Settings → Profiles → Customer Portal as well.

Save the visible modules before creating the account. When you later enable more modules, or allow creating or editing records, press the button again and the profile of `portal-api` is updated. If a matching name already exists, the CRM checks its settings first and identifies any conflict. Review the indicated setting or explicitly select a suitable active non-administrator account. A previously selected account keeps its permissions. Configure record sharing for the records customers need to access: when a portal module's records are private by default, the page shows a warning, and you add sharing rules for the role Customer Portal API in Settings → Sharing Access.

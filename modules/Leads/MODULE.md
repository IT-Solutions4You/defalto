# Leads

## Lead conversion

- `vtws_convertlead($entityvalues, $user)` in `include/Webservices/ConvertLead.php` owns the conversion. It creates the records as an active administrator and checks no permissions or input, so every caller must do it first. The callers are `Leads_SaveConvertLead_View` (Convert Lead window) and `Leads_Webservice_Model::convertLead()`.
- When a record cannot be created or a later step fails, only the records created by the same conversion are deleted. An existing organization reused by name must never be deleted. The cleanup calls the module handler directly, because `vtws_delete()` checks the session user, who may lack the Delete permission. The lead image is moved to the new record last.
- Webservice operation `convertlead` (POST, session required, parameter `element` Encoded) → `vtws_convertlead_element()` → `Leads_Webservice_Model::convertLead()`:
  - input `leadId`, optional `assignedTo` (default the session user) and `transferRelatedRecordsTo` (one of the created modules; default Potentials, Contacts, Accounts by priority), `entities` = `{Accounts|Contacts|Potentials: {create: true, field: value}}`;
  - result `{module: webservice id}`;
  - checks for the session user: DetailView, ConvertLead and EditView of the lead, CreateView of every created module, owner assignment (`hasOwnerAssignPrivilege()`), editable fields, referenced users (`hasAssignPrivilege()`) and DetailView of referenced records;
  - the created module always comes from the entity key. The submitted `name`, `source` and `imageAttachmentId` are ignored, because `vtws_convertlead()` would use them with administrator rights; the image is read from the lead;
  - an organization without `accountname` takes the mapped lead value and is left out when that is empty.

## Validation

- Convert a lead in the CRM and through the webservice, each with and without an opportunity and with an existing organization name. Repeat as a regular user without the Convert Lead permission, without Create of a target module and with an owner outside the role setting; nothing may be created.

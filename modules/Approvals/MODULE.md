# Approvals runtime ownership

- Owner: `Approvals_Install_Model` installs the request records (`df_approvals`, `df_approvalscf`, numbering `APR`),
  the rules table `df_approval_rules`, the handler `Approvals_Process_Handler`, the detail button
  `template:ApprovalButton.tpl:Approvals` on Quotes, SalesOrder, Invoice and PurchaseOrder, the related list
  "Approvals" on them, the global script `Approvals.js` (HEADERSCRIPT) and the settings link
  Settings > Automation > Approvals.
- Core registration: listed in `Install_Utils_Model::$registerModules` after InventoryItem, so fresh setups and the
  system migration install it through `installModule()`. `installTables()` and `migrate()` run on every system
  migration: they keep existing rules and requests, and `migrate()` changes no data.
- Rules: `Approvals_Rule_Model` – one rule per module (free version), settings as JSON in `df_approval_rules.config`:
  status field, trigger / required / pending / approved / rejected status values, approvers (user ids), e-mails on/off,
  `valid_from` (records created earlier are never processed), check type + `check_config`, restricted actions per phase.
  `setConfig()` normalizes the status values: trigger, pending and approved values always need an approval, the
  rejected value never does. `initial_value` (status of new records and copies, must not need an approval) and
  `convert_values` (status values in which an approved record may be converted; empty = after the approval). `transitions` (`[status => [next status, ...]]`: status values a user may choose in a status; a status without an entry has no limit, an empty list keeps the status; no form yet, saving the rule in Settings keeps the stored transitions; denied as `StatusChange` with `LBL_RESTRICTION_STATUS_TRANSITION`, Approvals.js hides them). Switching a rule off removes its restrictions (`deleteModuleSourceRules`).
- Checks: `Approvals_Check_Model::getInstance(type, config)` → `Approvals_<Type>Check_Model::evaluate($recordModel)`
  returns `['required' => bool, 'reason' => string, 'rows' => array]`.
  - `Always` – every record in a status that needs an approval is approved by an approver.
  - `ItemDiscount` – effective item discount `1 − price_after_overall_discount / (list price × quantity)` against a
    grid of limits: rows = value of a Products field (`row_field`), columns = value of a field of a referenced record
    (`column_field` = `<reference field>.<field>`, e.g. `account_id.industry`), `default_row`,
    `default_column`, `skip_rows`, `skip_services`; an empty cell is not checked, products without a list price are
    never checked. List price from `InventoryItem_Utils_Helper::decideItemPriceAndPriceBook()`.
  - New check types: add the class and its key to `Approvals_Check_Model::TYPES`.
- Process: `Approvals_Process_Model` (phases prepare / pending / approved).
  - The handler queues saved documents, their items (`InventoryItem` → `parentid`) and deleted requests;
    `processQueue()` runs once at the end of the request (shutdown, working directory set to the CRM root).
  - `processRecord()`: the latest request is valid while its fingerprint (currency, account/vendor, items with
    product, quantity, price, discounts) matches; a changed content → request `Invalid`, a pending request of a record
    that left the required status values → `Cancelled`. Without a valid approval and in a required status the record
    is checked: an earlier document (`quote_id`, `salesorder_id`) approved with the same fingerprint or a check without
    need → `Auto Approved` request (trigger status → approved status); otherwise a `Pending` request, status → pending
    value and an e-mail to the approvers.
  - Restrictions: record action rules (`Core_RecordActionPermission_Model`, source `Approvals`, scope all, deny),
    rewritten on every processing (`applyRestrictions()`): `restrictions[phase]` of the rule (reasons
    `LBL_RESTRICTION_<PHASE>`); `StatusChange` to the pending and approved value (`getSystemValues()`,
    `LBL_RESTRICTION_SYSTEM_STATUS`) and, while the document has no products, to every value needing an approval
    (`LBL_RESTRICTION_NO_ITEMS`); `Convert` in the approved phase outside `convert_values`
    (`LBL_RESTRICTION_CONVERT_STATUS`). A document reaching a value needing an approval without products (workflow,
    import, webservice) returns to `getReturnValue()` (initial, otherwise rejected value).
  - New records: the `vtiger.entity.beforesave` handler sets `initial_value` on every new record of the module
    (UI, copy, import, webservice) once the rule applies (`appliesToNewRecords()`).
  - Forms: `Approvals.js` loads `Approvals_StatusRule_Action` (status field, initial value, system values) on the
    edit and detail views of the module; a new record or a copy offers only the initial value, the system values are
    removed from the status field when it opens (`select2:opening`, edit, inline edit, mass edit; not the list search).
    The forms only hide values – the rules and the handler enforce them.
  - Decisions: `approve()`, `reject()` (comment required), `withdraw()` (requester or record owner) – action
    `Approvals_Decide_Action` (POST, CSRF), approvers only from the rule (no administrator exception). The form posts
    the request id (`approvalRequest`); the record is processed first and a decision about another request than the
    one the user saw is refused (`LBL_REQUEST_CHANGED`).
  - The process saves with `isWorkFlowFieldUpdate`, so field permissions of the current user's profile do not drop
    the status or the decision. An invalidated approval keeps its decision; the reason is appended to the comment.
  - Status: a record approved while in a trigger status or in the pending status moves to the approved status.
  - Code API: `isApproved($recordId)`, `getPhase($recordId)`, `getState($recordId)` (detail button),
    `Approvals_Rule_Model::getActiveInstance($module)?->evaluate($recordModel)`.
- Advance notice (discount check only): in preparation `getState()` runs the check and the detail button shows the
  items over the limit (`ApprovalRows.tpl`); the item window (`post.InventoryItemPopup.show` of InventoryItem) calls
  `Approvals_CheckItem_Action` → `Approvals_Process_Model::checkItem()` after every change, the totals of the unsaved
  item come from `Approvals_RecordItems_Model::calculateItem()` (same rounding as `InventoryItem_Record_Model`),
  numbers are converted from the user format by the InventoryItem field uitypes. Nothing is blocked by the notice.
- E-mails: `Approvals_Mail_Model` through ITS4YouEmails (related to the document), never to the current user.
- Privacy: the module sharing is Private (`postInstall()` sets it on every install / update). A request is owned by
  `Approvals_Rule_Model::getOwnerId()`: one approver → that user, more approvers → the group "Approvers – <module>"
  kept by `saveApproverGroup()` when the rule is saved (id in `config.approver_group_id`), none → the requester.
  The requester is the field `requested_by` (`getRequesterId()` falls back to the creator when it is empty). Everyone who sees the document sees the state and the decision in the detail button; the
  link to the request only when it is viewable.
- Restriction banner: `Approvals_Module_Model::hasOwnRestrictionPanel()` → the core banner "Restricted actions" skips
  the Approvals rules (`Core_RecordActionPermission_Model::isSourceInBanner()`); they are still enforced and the detail
  button shows them.
- Requests are not editable by hand: no add / quick create / import / duplicate / mass edit; Edit, Save, SaveAjax and
  MassSave throw; a `vtiger.entity.beforesave` guard refuses every save of a request outside the process (webservice,
  import); delete only for administrators (a deleted request makes the document be checked again).
- Settings: `Settings_Approvals_Module_Model::getConfigFromData()` + `validateConfig()` after `setConfig()` (the rejected
  status must be set and must not need an approval); saving reprocesses the records with Approvals restrictions
  (`Core_RecordActionPermission_Model::getSourceRecordIds()`); a field change in the form posts it back with
  `reload=1` (nothing saved, values kept). Disabling or uninstalling the module removes its restrictions.
- Scaling: documents in preparation and pending carry their restrictions as rows of `df_record_action_permission`
  (about 3 per document with the default settings); the core loads the ids of records with rules once per request.
  Abandoned drafts keep their rows – a dynamic check in the core would replace them for large volumes.
- Not covered yet: the document adjustment (a negative adjustment after approval is not checked), approval levels and cascades, approver roles, deadlines and reminders, the notification
  center. Items follow the `EditView` rule of their document (`InventoryItem_ParentEntity_Model`): while the phase
  restricts editing they are locked, otherwise a change invalidates the approval.
- Validation: `php -l`, `check_change.py`; manual flow: rule on, new quote → prepare restrictions, trigger status →
  pending request (or auto approval), approve / reject / withdraw, item change after approval → new check, record
  created before `valid_from` untouched, rule off → restrictions removed.

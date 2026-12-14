<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Approvals

## 1.1 - 2026-12-14

- The item discount check takes its limits from the discount matrix of Inventory Items (max. % of the cell, raised by an exception or a promotion with a higher discount); the grid in the approval rule is removed and the rule form links to the discount matrix.
- The items over the limit, the item window notice and the approval e-mail show where the limit comes from (cell of the matrix or exception).
- Documents of modules without automatic discounts (e.g. purchase orders) and items without a maximum in the matrix and without an exception are not checked.
- Discount limits by role (Settings > Inventory Items > Role limits): each role has its own limit (automatic discount only, matrix maximum or matrix maximum + X percentage points) and a limit up to which it approves (none, matrix maximum + Y percentage points or unlimited); a role without settings inherits them from its parent role, without any settings the matrix maximum applies as before.
- The item discount check uses the own limit of the requester's role; the limit source shows the role.
- A request goes to the nearest parent role of the requester that approves all items over the limit and has an active user (one user, or the group "Approvers – <role>" for more users); without such a role the approvers of the rule decide as before. The requester never approves his own request.
- The detail button shows the approver and the discount the role approves; e-mails and decisions follow the approvers of the request.
- The simplified product block of the edit view marks the items over the limit while they are edited ("Over limit" with the discount, the limit, its source and the approver in the tooltip) and shows below the block how many items will need an approval and who will approve them; also for a new document and with the account, currency and date selected in the form. Saving is not blocked.
- A negative adjustment of the document counts as a discount: it is split among the items in proportion to their totals. A positive adjustment is ignored. Changing the adjustment of an approved document makes the approval invalid (documents without an adjustment keep their approvals).

## 1.0 - 2026-12-14

- New module Document Approvals for quotes, sales orders, invoices and purchase orders.
- Approval rule per module in Settings > Automation > Approvals: status field, statuses that need an approval, approvers, e-mail notifications and the date the rule applies from.
- Checks: always approve, or item discount over a limit from a grid of product and partner values.
- Approve, reject with a comment, or withdraw a request from the document; approvers get an e-mail.
- Actions on documents waiting for an approval (edit, delete, convert, PDF, e-mail) can be restricted per phase; mass actions skip restricted records.
- A change of items, prices, discounts, currency or partner after an approval starts a new approval; a document converted from an approved one with the same items keeps the approval.
- Approval requests are private, numbered (APR) and cannot be created or edited by hand.

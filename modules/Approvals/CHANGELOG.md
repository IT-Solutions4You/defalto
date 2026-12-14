<!--
This file is part of Defalto, a CRM software developed by IT-Solutions4You s.r.o.

Copyright (c) IT-Solutions4You s.r.o.

This file is licensed under the GNU AGPL v3 License.
See LICENSE-AGPLv3.txt for more details.
-->

# Approvals

## 1.0 - 2026-12-14

- New module Document Approvals for quotes, sales orders, invoices and purchase orders.
- Approval rule per module in Settings > Automation > Approvals: status field, statuses that need an approval, approvers, e-mail notifications and the date the rule applies from.
- Checks: always approve, or item discount over a limit from a grid of product and partner values.
- Approve, reject with a comment, or withdraw a request from the document; approvers get an e-mail.
- Actions on documents waiting for an approval (edit, delete, convert, PDF, e-mail) can be restricted per phase; mass actions skip restricted records.
- A change of items, prices, discounts, currency or partner after an approval starts a new approval; a document converted from an approved one with the same items keeps the approval.
- Approval requests are private, numbered (APR) and cannot be created or edited by hand.

# Approvals – user guide

Approvals make sure that a quote, order or invoice is approved before it is sent. Until the approval the document
cannot be exported to PDF, sent by e-mail or converted to another document (the administrator decides which actions
are blocked).

## How it works

1. You prepare the document as usual – add products, prices and discounts. A new document or a copy always starts in
   the initial status (for example **Created**); other statuses are offered after it is saved.
2. When it is ready, change its status to the status that starts the approval (for example **Reviewed**). This and
   the other statuses that need an approval can be set only when the document has products.
3. The CRM checks the document:
   - everything is within the rules → the document is **approved automatically** and moves to the approved status,
   - otherwise an **approval request** is created, the document waits for approval and the approvers get an e-mail.
4. The approver opens the document and decides with the **Approval** button: **Approve** or **Reject** (a rejection
   needs a comment). You get an e-mail with the decision.
5. An approved document can be exported to PDF, sent and converted. Creating another document (for example a sales
   order from a quote) can wait for a status the administrator chose (for example **Accepted**). A rejected document
   returns to preparation – change it and send it for approval again.

The status while waiting and the approved status are set by the CRM; you cannot choose them yourself.

While a document waits for approval it cannot be edited. You can **withdraw the request** with the Approval button and
return the document to preparation.

## Notice while you prepare the document

With the check "Item discount over the limit" you see in advance what will need an approval:

- the item window shows below the item whether its discount is within the limit or over it, and where the limit comes
  from (the discount of the organization or an exception),
- the **Approval** button of a document in preparation turns orange ("Not approved · 2 over the limit") and lists the
  items over the limit; when everything is within the limits it says the document will be approved automatically,
- with the simplified product block the edit view marks every item over its limit with "Over limit" next to its
  discount (point at it to see the discount, the limit, where the limit comes from and who would approve it) and a
  line below the items says how many items are over the limit and who will approve them. It works for a new document
  too and uses the customer, currency and date selected in the form.

The notice does not block anything – a higher discount is allowed, it just goes to the approver. The approver shown
for one item is a preview: when the document goes for approval, the approver is chosen for all items over the limit
together, so it can be a higher role.

A negative **Adjustment** of the document counts as a discount: it is split among the items in proportion to their
totals (for example −10 on items worth 100 lowers every item by 10 %). A positive adjustment (a fee) does not change the
check. Changing the adjustment of an approved document makes the approval invalid, the same as changing an item.

## Status options

The status field offers only the status values that make sense in the current status (e.g. a document in preparation
can only go to "Reviewed"; a delivered quote to "Accepted" or "Rejected"). The approval process sets the waiting
and approved status itself. Which status leads where is set by the administrator in the approval rule.

## Changes after approval

When items, prices, discounts, the currency or the partner change after the approval, the approval is no longer valid
and the document is checked again. Other fields (notes, dates, assignment) can be changed freely.

## Where to see the approval

- The **Approval** button in the document detail shows the state, the reason and the decision.
- The actions not available before the approval are listed in the Approval button.
- Approval requests are private: the approver (or the approver group) sees them in the **Approvals** list (filter by
  status "Pending") and in the **Approvals** tab of the document. The requester is shown in the field "Requested By";
  others see the state and the decision only in the Approval button of the document.

## Discount over the limit

With the check "Item discount over the limit" the discount of every item is compared with its price list price – a
lowered unit price and the overall discount count too. The maximum discount comes from the discount assigned to the
organization (module Discounts, tab Discount definition): the column **Maximum discount** of the category of the product
or service, or the field Default Max. Discount when the category has no percentages. A discount exception that gives the organization a higher discount raises the limit to
that discount. A discount up to the limit is fine, a higher one needs an approval; the column "Limit source" shows where
the limit comes from. Not checked: products priced on request, items without a maximum and without an exception
(therefore also organizations without a discount), and documents of modules without automatic discounts (e.g. purchase
orders).

## Limits by role

The administrator can give each role its own limits (Settings > Inventory Items > Role limits):

- **Own limit** – the discount a user of the role gives without an approval: only the automatic discount, the
  maximum discount, or the maximum discount + X percentage points.
- **Approves up to** – the discount a user of the role approves for users of the roles below: nothing, the
  maximum discount + Y percentage points, or without a limit.

A role without its own settings uses the settings of its parent role; without any settings the maximum discount applies
and the approvers of the rule decide. Your own limit depends on your role – the column "Limit source" shows it (for
example "Wholesale × CRM Applications · role Sales Person").

A request over your limit goes to the nearest role above yours that approves all items over the limit and has an
active user. One user decides alone; with more users any of them decides (they share the group "Approvers – <role>").
The Approval button shows who decides and up to what discount (for example "Approver: Jane Smith (Sales Manager,
approves up to 30 %)"). When no role above yours can approve the discount, the approvers of the rule decide. You never
approve your own request.

## For administrators

Settings > Automation > Approvals: switch approvals on for a module, choose the status values, the approvers, the check
and the actions not available before the approval. Records created before the date "Applies to records created from"
are not checked. The limits of the check "Item discount over the limit" are set in the module Discounts; the rule form
links to it. The limits of the roles and who approves for them are set in Settings > Inventory Items > Role limits
(the tab is shown while the Approvals module is active).

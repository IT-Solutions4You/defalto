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

- the item window shows below the item whether its discount is within the limit or over it,
- the **Approval** button of a document in preparation turns orange ("Not approved · 2 over the limit") and lists the
  items over the limit; when everything is within the limits it says the document will be approved automatically.

The notice does not block anything – a higher discount is allowed, it just goes to the approver.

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
lowered unit price and the overall discount count too. The maximum discount comes from a grid set by the administrator
(for example product category × price category of the partner). A discount up to the limit is fine, a higher one needs
an approval. Products priced on request are not checked.

## For administrators

Settings > Automation > Approvals: switch approvals on for a module, choose the status values, the approvers, the check
and the actions not available before the approval. Records created before the date "Applies to records created from"
are not checked.

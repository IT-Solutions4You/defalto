# Changelog

## 1.12 - 2026-12-14

- Refactoring: the automatic item discounts are split into smaller classes (settings, matrix, exceptions, decision, document, records, item updates, organization overview); behaviour is unchanged.
- Documents saved again at the end of the same request (for example a status change by the document approval) no longer save the rows of the simplified product block twice.
- The maximum discount (max. %) of the discount matrix is now the limit of the document approval check "Item discount over the limit"; an exception or a promotion with a higher discount raises it.
- Settings > Inventory Items has a new tab Role limits (shown while Document Approvals is active): the own discount limit of each role and the discount it approves for the roles below, inherited from the parent role when a role has no settings of its own.
- Simplified product block: with an active document approval rule "Item discount over the limit" the rows over the discount limit get the badge "Over limit" (tooltip with the discount, the limit, its source and the approver) and a line below the block says how many items will need an approval. Saving is not blocked.

## 1.12 - 2026-12-09

- Automatic item discounts: new items (and items whose product is changed) get a discount from a matrix of a product or service picklist (rows) and an organization picklist (columns), with default rows and columns. Administrators set the matrix, the fields and the documents that use it (Quotes, Sales Orders and Invoices by default) in Settings > Inventory Items > Discounts; a row can be excluded with Do not apply. Saving the settings does not change saved documents.
- Organizations have a new Discount group field (A, B, C), used by default for the columns of the matrix. Items store the automatic discount and the matrix cell it comes from. Existing installations get the new fields on the next system update.
- The item window shows whether the discount of a line is automatic or manual (with the automatic value); a user who may edit discounts keeps the discount they enter.
- The simplified product block has a Discount column: a percentage per line, editable by users who may edit discounts, coloured by automatic or manual discount. A discount given as an amount on older items is kept until a percentage is entered.
- When the organization of a document is changed in the edit view or in the detail view, the user is asked whether to recalculate the automatic discounts; manual discounts are kept and their hint shows the automatic value for the new organization. In the edit view the recalculation is saved together with the document (cancelling the edit changes nothing); in the detail view it is saved at once. Other edits of a document never change the discounts.
- Lines created through the API without a discount get the automatic discount (an import keeps the lines exactly as in the file); the automatic discount fields cannot be set through the API.
- New button Recalculate automatic discounts under the items (detail view of both product blocks, and the edit view of a saved document with the simplified block): it shows how many lines would change, recalculates only the automatic discounts after a confirmation and says when the discounts are up to date. It is shown only when automatic discounts are on for the document, the matrix is not empty, the user may edit the items and the document is not locked.
- Settings > Inventory Items > Discounts has Locked states per document: status values (none by default) in which the existing lines of a document are never recalculated (no button, no question after an organization change, a recalculation request is refused). New lines still get the automatic discount.
- The recalculation question no longer says "for the new organization", because it is also used by the new button.
- Discount exceptions (groundwork, no settings screen yet): a discount for an organization, a discount group or all customers, on one product or service, a category or all items, with an optional validity period, minimum quantity and note. An exception wins over the matrix (even when it is lower); the more specific one wins (organization before group before all customers, item before category before all items). The validity is checked against the date of the document (the invoice date of an invoice, the creation date of other documents) and the minimum quantity against the quantity of the line. Existing installations get the new table on the next system update.
- Settings > Inventory Items > Discounts has the list of Exceptions and promotions under the matrix: for whom, on what, discount, validity, minimum quantity, note and state (active, scheduled, expired, inactive), filtered to the active ones or all. Exceptions are added and edited in a window (an organization or a product and service is chosen with the usual search and select, dates and numbers in the user's format), and can be deactivated, activated again or deleted after a confirmation. A link with an organization opens the window prefilled for that organization.
- Volume discounts follow the quantity: changing the quantity of a line with an automatic discount (item window, simplified product block, API) decides the discount again for the new quantity and the date of the document, and the edit windows show the new discount while typing. Manual discounts are kept and only their hint is updated, a discount sent through the API together with the quantity wins, and documents in a locked state are not changed. A product picked in the item window keeps the entered quantity.
- Organizations have a Discounts widget in the summary: the discount group and the discounts the organization gets today (on what, discount, source: matrix, account or group exception, promotion until a date, volume discount from a quantity), with a link to add an exception for administrators. It is shown only when automatic discounts are set up; existing installations get it on the next system update. The overview of the matrix now uses the same cells as the discount of a line (also the default row with the organization's column).

## 1.11 - 2026-11-26

- Reports of Inventory Items can use the fields of the parent document (Quotes, Sales Orders, Invoices, Purchase Orders), for example to filter by order status or group by the salesperson of the order. Existing installations get the missing link on the next system update.
- Item reports show only the items of documents the user may view, and never count items of deleted documents.
- Through the API, items can be created, changed or deleted only by users who may edit the document of the item.
- Remarks of the meeting on the simplified product block (PT0001): the first total is called "Total without VAT" when the company has taxes (in the edit view, the detail view and the summary widget); the extra Total row under the table of the detail view is removed (it repeated the first total); the amounts follow the user's settings of the currency, the symbol is placed before or after the number as the user has set it, and the quantity, price, tax and total of the rows are formatted with the decimal and grouping separator of the user in the detail view and in the summary widget (the widget had a dot and the detail a comma before); the Item Details block in the Details tab no longer has the top margin, so it is aligned with the blocks of the other tabs; Settings > Inventory Items > Fields cannot be changed while the simplified product block is on (the fields are shown, a message explains why, there are no Save and Cancel buttons and `Settings_InventoryItem_FieldsSave_Action` saves nothing). Checked: after the switch from the standard block the discounts, tax, price book and purchase cost of the items are kept when the quantity of an item is changed and saved, only the amounts are recalculated.
- Simplified product block, edit view: a text row ends at the Tax column like the description (the Total column is empty), the description of a product or service row starts at the same place as the item name (an invisible handle has the width of the drag handle), the Adjustment is shown with the decimal places of the user and an empty adjustment is shown as 0, the Price Book, Currency and Tax Region button groups in the block header have more space between them.
- Remarks of the tester (PT0033) on the simplified product block: the Text / Products / Services buttons are under the item names (in the first column of the table footer, next to the totals), the name of the item is bold in the input, the description ends at the Tax column, the Adjustment number is aligned to the right. The currency symbol of the document is shown in the price input of every row, in the Total of the row and in all totals (and the Adjustment) in the edit view, in the detail view and in the summary widget; changing the currency of the document changes the symbols in the edit view at once, also in the rows added later. The standard product block is not changed.
- The rows of the simplified product block can be reordered in the edit view: drag the handle (arrows icon) at the start of the item name up or down. The order is saved with the document (the `position` of every row is posted and `InventoryItem_SimplifiedItems_Model::saveRows()` sorts the rows by it before it sets the sequence); a new row is added at the end. The detail view and the summary widget show the saved order.
- The detail view of the simplified product block looks like the table of the standard block: the item name is bold with an icon next to it which opens the product or service in a new window, below the table on the right are the totals Total, VAT, Total with VAT, Adjustment and Grand Total (a company without taxes has only Total, Adjustment and Grand Total). The summary widget shows the same totals.
- The simplified product block has the Adjustment of the document, which was missing: it is edited in the edit view under the totals, the Grand Total there is recalculated while typing and is saved as the total with the tax plus the adjustment.
- The simplified product block has the Currency, Tax Region and Price Book selects of the document in the header of the block, with the same look as the standard block (button groups with a dropdown). Changing the currency or the price book asks for a confirmation and reloads the prices of the product and service rows from the price book (new rows take the price from the selected price book); the price book list is filtered by the currency. Changing the tax region reloads the taxes of the rows.
- The Total column of a row now includes the tax. The row total takes the item discount and the overall discount into account, so the sum of the rows equals the totals of the document. The discounts themselves are not editable in the simplified block, existing values are kept and applied.
- The unit of a row is a text input like in the standard block (not a select); it is filled with the translated unit of the product or the service when it is selected and any text can be written.
- Every product and service row has a description on its own line: a textarea of one line which grows to 4 lines when it has focus and shrinks back when it loses it. Text rows have no description. The detail view and the summary widget show the description under the item.
- The purchase cost of the product is stored in the item when a product is selected (converted to the currency of the document) and the margin is calculated on save. The purchase cost and the price book of each row are saved together with the item although they are not visible. The totals of the document (price after discount, tax, purchase cost, margin, grand total) are recalculated from the items on every save.

## 1.10 - 2026-11-22

- New setting Settings > Inventory Items > Product block: switch between the standard product block and the simplified product block.
- In the simplified product block the items are added, edited and removed directly in the edit view of the record (item name, quantity, unit, price and total only). The detail view and the summary widget show the same five columns read-only, without the Add menu or editing.
- The new table `df_inventoryitem_settings` stores the setting; it is created on install and module update.
- Saving the product block setting shows the standard success notification in the top right corner (the page is no longer reloaded).
- The edit view of the simplified product block has the same Text / Products / Services buttons as the standard block, shown by the same rule (the user can edit the document and the module is an active item module). A button adds a row instead of opening a dialog.
- A Products or Services row has the ajax autocomplete of the standard block: choosing a record fills the item name, quantity (when empty), unit and price (by the currency and price book of the document), and keeps the link to the record. This also works when the document is created.
- A new document starts with no row: the user chooses whether the first row is a text, a product or a service.
- A text row has the full width of the table and only the text (no quantity, unit, price or total).
- A Products or Services row must be chosen from the list of records; the document cannot be saved with an unselected row.
- Taxes defined in Settings are carried over to the simplified block. When the company uses taxes, the rows get a Tax column (the taxes of the selected product, depending on the tax region of the document, or no tax) and the totals show the price without VAT, the VAT and the price with VAT. The tax of a row is saved the same way as in the standard block. A company without taxes keeps the five columns and a single total.
- The unit and tax selects of the rows use select2 (searchable), like the selects in the rest of the system.

## 1.9 - 2026-11-30

- A line with a selected 0 % tax, such as an exemption or reverse charge, keeps that tax also when it is saved by a user whose number format has no decimals or through the API with the tax named (`tax_id`), so the VAT summary lists the 0 % group.
- An API line sent with 0 % and without a tax id is saved without tax; a 0 % tax is no longer guessed for it, and a 0 % tax already on the line is kept.
- Discounts in the items block and in the item dialog now follow the profile permissions of the Inventory Items fields: a discount can be hidden completely, shown read-only, or left editable for each profile.
- The Overall Discount button is hidden or disabled for profiles without permission, and changing the overall discount is refused on the server without it.
- Changing the quantity or price of a line keeps its existing discount and recalculates the totals, even when the user cannot edit discounts.

## 1.8 - 2026-10-30

- The Items widget now appears first in the right summary column, uses the user's language for its title, and keeps long item lists compact with visible headings and totals.
- When a record rule restricts converting a document (record action permissions, for example while a quote waits for approval), the conversion links in the detail view are hidden and the item review dialog and its save refuse the conversion with the reason.
- When editing a document is restricted, its items block no longer shows the Text / Products / Services buttons, and changing items is refused with the reason of the restriction instead of a general permission message.

## 1.7 - 2026-10-27

- The item review dialog shown before copying items to another document no longer repeats an introductory text above the table, and its table header has the same background as list view headers. When a Purchase Order is created, the billing and shipping address fields are shown without the "Which address should be copied?" selector.

## 1.6 - 2026-10-26

- The Items widget in the summary has an Add menu (Text, Products, Services) that opens the item dialog; after saving only the widget with its totals is reloaded.

## 1.5 - 2026-10-26

- Items of a read-only document (or a document you are not allowed to edit) can no longer be added, changed, deleted, reordered or recalculated. The item dialog does not open and the buttons for changing items, overall discount, adjustment, price book, currency and region are hidden or disabled in the items block.

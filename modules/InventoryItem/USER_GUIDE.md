# Inventory Items

Inventory items are the product and service lines of inventory documents (Quotes, Sales Orders, Invoices and similar). When a selected product has an image, the item editor displays it.

The unit of an item (for example Hours, Carton or Pieces) comes from the product or service and is shown in your language in the item block, in the item window and in the review window. Units are translated with the translations of the product and the service.

## Taxes at 0 %

A line can use a tax with 0 %, for example an exemption, reverse charge or export. Create such a tax with 0 % in **Settings > Tax Management > Taxes**. If a product or service has its own taxes, enable the 0 % tax on it as well, because the item window offers only those taxes. Then select the tax on the line. The line keeps the selected tax also at 0 %: it stays selected when you edit the line, it is copied when another document is created from this one, and the VAT summary (for example in the PDF) lists it as its own 0 % group. To save a line without tax, choose no tax. A tax that is deactivated later is removed from a 0 % line the next time the line is saved.

Through the API, items can be created, changed or deleted only by a user who may edit their document; an item can be moved only to a quote, order, invoice or purchase order the user may edit.

Through the API, a line keeps a 0 % tax when the request names the tax (`tax_id`). A line sent with 0 % and no `tax_id` gets no tax; on an existing line this removes a standard tax, while a 0 % tax already on the line is kept.

## Read-only documents

When a document is read-only (or you are not allowed to edit it), its items are locked as well. The items block shows the lines and totals, but you cannot add, edit, duplicate, delete or reorder lines, nor change the overall discount, adjustment, price book, currency or region.

## Item reports

Reports with **Inventory Items** as the primary module can use the fields of the parent document: in Columns, Filters and Grouping, the fields of the **Parent** field are offered for each document type, for example the status, account or assigned user of a sales order. For the salesperson, use the assigned user of the parent document: the **Assigned To** of an item is set when the line is created and does not change when the document is later assigned to someone else.

A report shows only the items of documents you are allowed to view, so different users may see different totals. Items of deleted documents and items without a document are never counted.

## Unit price permissions

If your profile may only view the unit price, the price of a selected product is filled in automatically and cannot be changed. A product without a catalogue price (price on request) still lets you enter a price.

## Adding items from the summary

The **Items** widget is the first widget in the right summary column of a quote, sales order, invoice or purchase order. A long item list scrolls inside the widget while its column headings and total remain visible; the grand total and margin stay below the list. The widget has an **Add** menu next to **Details**. Choose **Text** or an item type (Products, Services; only active modules are offered) to open the same item dialog as in the items block. After saving, the widget shows the new line and the updated totals and you stay in the summary. The overall discount of the document is applied to the new line. The menu is not shown when you are not allowed to edit the document.

## Creating a document from another document

Documents with items (for example a credit note created from an invoice) can be created from the detail view of the source document. Depending on the configuration, the action either opens the new document directly with all items copied, or first shows a window with the items of the source document.

In that window (titled **Review items**) you can change the quantity or the price of each product row, or tick **Remove** to leave the row out. New products cannot be added. Discounts and tax of the source rows are kept and recalculated for the changed values; a fixed discount amount is shown for information and is not changed. The window also shows the fields chosen by the administrator and all mandatory fields of the new document; mandatory fields must be filled in before saving. Click **Save** to create the new document immediately; you are taken to its detail view. If you close the window, nothing is created and the source document stays unchanged.

Administrators configure each conversion in **Settings > Inventory > Conversions**: whether the items are reviewed in the window, which item fields (quantity, price) can be edited, and which fields of the new document (for example subject or due date) appear at the top of the window. Values entered there are saved into the new document. The review in the window is switched on by default for every conversion.

The **Field mapping** button of each conversion lets an administrator decide which field of the source document fills which field of the new document. Fields with the same name are still copied automatically. The mapping reads from left to right: the field of the source document, then the field of the new document. After you choose the source field, only fields of a compatible type are offered as the target (for example a date can only go to a date field). Choose **Not copied** as the source for a field that should stay empty in the new document.

## Restricted conversion

If creating another document from a quote, sales order or invoice is restricted (for example while the quote waits for approval), the conversion links are hidden and the item review dialog shows the reason instead of creating the document.

When editing the document itself is restricted, its items cannot be added or changed either: the buttons for adding text, products and services are hidden and any attempt shows the reason of the restriction.

## Discount permissions

Discounts follow the field permissions of the **Inventory Items** module (Settings > Profiles), so a company can choose how discounts work for each profile:

- **No discounts at all:** deactivate the Discount field (or make it invisible in every profile). The discount is hidden in the item dialog and in the items block.
- **Hidden for some profiles:** make the Discount field invisible for that profile (for example sales representatives). Other profiles, such as a sales manager, still see and enter discounts. Prices and totals still include discounts already given.
- **Visible but not editable:** set the Discount field to read-only. The user sees the discount but cannot change it.
- **Anyone can set discounts:** keep the field editable for all profiles (default).

The overall discount button of the items block follows the same rule for the Overall Discount field, together with the Overall Discount field of the document itself. A user who cannot see it does not get the button, and a user who can only view it cannot change it.

Changing the quantity or price of a line never removes its existing discount: the discount stays and the line and totals are recalculated, even if the user cannot edit discounts. New lines take the overall discount already set on the document.

## Simplified product block

For small companies with very simple documents, an administrator can switch the product block in **Settings > Inventory Items > Product block**:

- **Standard product block (default):** items are added and edited in the detail view of the record, with all item fields, discounts, taxes and price books.
- **Simplified product block:** items are added, edited and removed directly in the edit view of the record. Each row has only the item name, quantity, unit, price and total, and the grand total is shown under the table. If taxes are defined in the settings, each row also has a **Tax** column (the taxes of the selected product, or no tax) and the totals show the price without VAT, the VAT and the price with VAT. A new document has no row at the start. Under the item names (left of the totals) are the same **Text**, **Products** and **Services** buttons as in the standard block; each adds a row. In a Products or Services row, start typing (or click into the empty name) to pick a record from the list: its name, unit and price are filled in and you can still change them (a product or service row must be chosen from the list). A **Text** row has the full width of the table and only the text. The detail view and the Inventory Item summary widget show the same columns, read-only: there is no Add menu and the items cannot be changed there.

Above the items the simplified block has the **Currency**, **Tax Region** and **Price Book** of the document. Choosing a price book (or changing the currency) reloads the prices of the product and service rows from it; rows added later take their price from the selected price book. The **Unit** is a text field (like in the standard block), filled with the unit of the product or service when it is selected; you can write any other text. Below every product or service row is a **Description**: it is one line, grows to four lines when you click into it and shrinks back when you leave it. The **Total** of a row includes the tax. The symbol of the currency of the document is shown in the price, in the Total of the row and in all totals, also in the detail view and in the widget. Under the table are the totals of the document: Total, VAT, Total with VAT, **Adjustment** and Grand Total (without taxes only Total, Adjustment and Grand Total). The Adjustment is a number you can write under the items in the edit view (it can be negative) and it is added to the Grand Total. To change the order of the lines, drag the arrows icon in front of the item name up or down in the edit view; the order is saved when you save the document. In the detail view the item name is bold and the icon next to it opens the product or service in a new window. The purchase cost of the product is saved with the item and the margin is calculated when the document is saved (it is not shown in the block, but you can use it in reports); the totals of the document are recalculated from the items.

The first total is called **Total without VAT** when taxes are defined. The amounts use your own currency settings (symbol before or after the number, decimal and thousands separator). While the simplified product block is on, the **Fields** tab in Settings > Inventory Items only shows the fields and cannot be changed (the simplified block has fixed columns); switch to the standard product block to change them.

With a document approval rule using the check "Item discount over the limit" (Document Approvals), a row whose discount is over the limit gets the mark **Over limit** next to its discount; point at it to see the discount, the limit, where the limit comes from and who would approve it. Below the items a line says how many items are over the limit and who will approve them. You can still save the document; it goes for approval when it is sent.

Switching the setting does not change the stored items. Existing items stay on the document; the discounts of older items are kept and applied in the row totals. A discount given as an amount (not a percentage) is kept until you write a percentage into the **Discount** column of the row.

## Automatic discounts

The CRM can propose the discount of an item automatically, from the product or service and the organization of the document.

### Setting up (administrators)

Open **Settings > Inventory Items > Discounts**:

- **Matrix fields:** choose a picklist of products for the rows (for example Product Category), a picklist of services for the rows of services (for example Service Category) and a picklist of organizations for the columns (by default the new **Discount group** field with the values A, B and C). Choose **Not used** to switch off automatic discounts for products or for services.
- **Documents with automatic discounts:** tick the documents that use them (Quotes, Sales Orders and Invoices by default). With nothing ticked, automatic discounts are off.
- **Locked states:** for each document you can choose status values (for example Delivered, Paid or Cancelled) in which the document is locked for automatic discounts. A locked document has no **Recalculate automatic discounts** button, changing its organization does not offer the recalculation, and its existing lines are never recalculated. New lines still get the automatic discount. No status is locked by default; documents without a status field (shown as such) cannot be locked.
- **Discount matrix:** in each cell write the automatic % and, if you like, a maximum %. The maximum is the limit of the document approval check "Item discount over the limit"; with Document Approvals active, the tab **Role limits** sets the limit of each role from it (only the automatic discount, the maximum, or the maximum + percentage points) and up to what discount a role approves for the roles below. An empty cell means 0 %. The row **Other / default** is used for products and services whose value has no row of its own (or no value), the column **Default** for organizations without their own column. Tick **Do not apply** on a row so that its items never get an automatic discount.
- Click **Save**. Percentages must be between 0 and 100, and the maximum must not be lower than the automatic discount.

Then fill in the **Discount group** of your organizations (in the organization record, in the same block as the price book).

Saving the settings does not change saved documents; the new values are used for lines added later and when the discounts are recalculated.

### Exceptions, promotions and volume discounts (administrators)

Below the matrix, in **Exceptions and promotions**, you can give a discount that differs from the matrix. Click **Add exception** and choose:

- **For whom:** one **Account** (type its name or click the search icon), a **Customer group** (the values of the organization field used for the matrix columns, for example A, B, C) or **All customers**.
- **On what:** one **Product or service** (choose Products or Services, then the item; only active items can be chosen), a **Category** of products or services (the values of the field used for the matrix rows) or **All items**.
- **Discount** in %, and optionally **Valid from** / **Valid until**, a **Min. quantity**, a **Note** and **Active**.

Examples:

- **Special price for one customer:** Account = the customer, On what = the product, Discount = 15 %, no dates (permanent).
- **Promotion:** For whom = All customers, On what = a category, Discount = 10 %, valid from 1 December to 31 December. Before the start it is shown as **Scheduled**, after the end as **Expired**.
- **Volume discount:** On what = the product, Discount = 8 %, Min. quantity = 100. Lines with fewer than 100 pieces keep the matrix discount. For several steps add several exceptions (for example 50 pieces 5 %, 100 pieces 8 %); the line gets the highest step it reaches. Volume discounts follow the quantity: when the quantity of a line with an automatic discount is changed (in the item window, in the simplified block or through the API), the discount is decided again for the new quantity (also downwards). A manual discount is kept; only its hint shows the automatic value for the new quantity. Lines of a document in a locked state are not changed.

Which discount a line gets:

- An exception always replaces the matrix discount, even when it is lower.
- Only exceptions that are active, valid on the date of the document (the invoice date of an invoice, the creation date of other documents) and whose minimum quantity the line reaches are considered.
- The most specific exception wins: an exception for the account beats one for its group, which beats one for all customers. For the same customers, an exception for the item beats one for its category, which beats one for all items.
- When several exceptions are equally specific, the higher discount wins.

The list shows the active exceptions; choose **All** in **Show** to see also the expired and deactivated ones. Use the buttons of a row to edit an exception, to deactivate it (it stays in the list and can be activated again) or to delete it. Existing documents are not changed; use **Recalculate automatic discounts** on a document to apply a new exception to its lines.

The summary of an organization has a **Discounts** widget: the discount group of the organization and the discounts it gets today, with what they apply to, the percentage and the source (discount matrix, account exception, group exception, promotion with its end date, volume discount from a quantity). It is shown only when automatic discounts are set up. Administrators can click **+ Exception** in the widget to add an exception for that organization.

### Working with automatic discounts

- When you add a product or service, or change the product of a line, the line gets the automatic discount for the organization of the document. If you may edit discounts, you can still change it; your value is kept.
- In the item window a badge under the discount shows **Automatic** (blue) with the automatic percentage, or **Manual** (yellow) with the automatic value the line would have. Point at the badge to see the matrix cell (row × column) the discount comes from.
- In the simplified product block, the **Discount** column shows the percentage of each line, in the same colours. You can type a percentage if you may edit discounts; otherwise it is shown read-only. Users who may not see discounts do not get the column.
- When you change the organization of a document (in the edit view or directly in the detail view), the CRM asks whether to recalculate the discounts, with an example of the change. **Recalculate discounts** updates only the lines with an automatic discount; manual discounts are kept, and their hint shows the automatic value for the new organization (if that value is the same as the manual discount, the line becomes automatic). In the edit view the lines show the new discounts at once, but they are saved only when you save the document; if you cancel the edit, nothing changes. In the detail view the recalculation is saved immediately. **Keep discounts** leaves all lines as they are. Editing a document without changing its organization (for example its date or status) never changes the discounts. When no line would change, nothing is asked.
- To recalculate the discounts without changing the organization (for example after the matrix or the discount group of the organization was changed), click **Recalculate automatic discounts** under the items. In the detail view the CRM shows how many lines would change and saves the recalculation after you confirm it; when nothing would change, it says the discounts are up to date. In the edit view of a saved document (simplified product block) the button uses the organization and status selected in the form, updates the lines after you confirm and saves them together with the document. Only lines with an automatic discount change. The button is shown only when automatic discounts are on for the document, the matrix is filled in, you may edit the items and the document is not in a locked state; it is not offered for a new or duplicated document.
- Lines created through the API without a discount also get the automatic discount. An import keeps the lines exactly as they are in the file: no automatic discount and no recalculation. When a document is created from another document with the standard product block, the lines are copied with their discounts. With the simplified product block, copied lines with an automatic discount get the automatic discount for the organization of the new document, manual discounts are kept.

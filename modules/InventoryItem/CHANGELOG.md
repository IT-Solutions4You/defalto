# Changelog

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

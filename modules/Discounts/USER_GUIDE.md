# Discounts

A discount says how much an organization gets off the products and services of each category. It is offered automatically in quotes, sales orders and invoices.

## Creating a discount

1. Create a record and give it a name, for example "Wholesale". Fill in **Default Discount** and, if you use document approvals, **Default Max. Discount**: they apply to all categories of products and services at once.
2. If some categories have a different discount, open the tab **Discount definition**. The rows are the product categories and the service categories.
3. Fill in the **Automatic discount** (offered on new lines) and, if you use document approvals, the **Maximum discount** (a higher discount needs an approval). Then click **Save**.
4. Choose the discount in the field **Discount** of the organizations.

## Good to know

- A category without percentages uses the default discount of the record, also products and services without a category. To give a category no discount, write 0.
- With only the maximum filled in, the automatic discount of the category is 0 %.
- The maximum must not be lower than the automatic discount.
- An organization without a discount gets no automatic discount.
- Special prices of single products belong to the module **Discount exceptions**; they win over the category.
- Duplicating a discount copies the percentages too.
- When a category is renamed in the picklist settings, its percentages stay. When it is deleted, its row is removed and the products use the default discount.
- Saved documents do not change by themselves; use **Recalculate automatic discounts** on the document.

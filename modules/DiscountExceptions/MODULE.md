# Discount Exceptions

- Entity module (`df_discountexceptions`, `df_discountexceptionscf`) for discounts of single products and services. Accounts reference it by `discountexceptionid`; the related list Accounts uses that field, so Accounts must be installed first. There are no exceptions for all customers.
- The rows are stored in `df_discountexceptions_item`, owned by `DiscountExceptions_Item_Model`: product or service, discount, `valid_from` / `valid_to` (calendar dates, inclusive, null = open) and `min_quantity` (null = any). A product may have several rows.
- `getItemRow($exceptionId, $productId, $quantity, $date)` returns the applicable row with the highest discount. The date is the document date, see `InventoryItem_DiscountDocument_Model::getDocumentDate()`. `QUANTITY_TOLERANCE` is shared with the quantity change check of InventoryItem.
- `saveRows()` validates all rows before the first write and keeps the ids of existing rows: items store the row id in `auto_discount_source`. Only rows listed as deleted are removed. A new row needs an active product or service; a stored row may keep an inactive one.
- Tab "Discount definition": `DETAILVIEWTAB` link to `DiscountExceptions_Detail_View::showDefinition()`, `Definition.tpl`, `DefinitionRow.tpl`, `resources/Detail.js`; saved by `DiscountExceptions_DefinitionSave_Action` (EditView of the record, write access).
- `DiscountExceptions_Save_Action` copies the rows when a record is duplicated.
- Validation: `php -l`, `node --check`, and on an installation: add, edit and remove rows, check the validity limits and the minimum quantity on a document, duplicate a record.

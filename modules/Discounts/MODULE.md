# Discounts

- Entity module (`df_discounts`, `df_discountscf`) for the discounts of item categories. Accounts reference it by `discountid`; the related list Accounts uses that field, so Accounts must be installed first.
- The percentages are rows of `df_discounts_definition` (`discountid`, `item_module` Products / Services, `category`, `discount`, `max_discount`), owned by `Discounts_Definition_Model`. The row of the other items has `category` `__default__` (`OTHER_CATEGORY`) and an empty `item_module`. Categories are the values of `CATEGORY_FIELDS` (`productcategory`, `servicecategory`), stored as picklist values, not translations.
- `getItemRow()` returns the row of the category, else the row of the other items, else null. The decision (exception before category, 0 % without a row) belongs to InventoryItem (`InventoryItem_DiscountResolver_Model`).
- `saveRows()` validates all rows before the first write and keeps the ids of existing rows: items store the row id in `auto_discount_source`. A row with both percentages empty is deleted; only a maximum means 0 % automatic.
- Tab "Discount definition": `DETAILVIEWTAB` link to `Discounts_Detail_View::showDefinition()`, `Definition.tpl`, `resources/Detail.js`; saved by `Discounts_DefinitionSave_Action` (EditView of the record, write access).
- `Discounts_Save_Action` copies the definition when a record is duplicated.
- `Discounts_Picklist_Handler` (`vtiger.picklist.afterrename`, `vtiger.picklist.afterdelete`) renames or deletes the rows of a changed category in all discounts. A deleted category is not moved to its replacement value.
- Validation: `php -l`, `node --check`, and on an installation: save, clear and reopen the definition, duplicate a record, rename and delete a category.

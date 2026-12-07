<?php
/**
 * This file is part of the IT-Solutions4You CRM Software.
 *
 * (c) IT-Solutions4You s.r.o [info@its4you.sk]
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

$languageStrings = [
    'InventoryItem' => 'Inventory Item',
    'SINGLE_InventoryItem' => 'Inventory Item',
    'LBL_GENERAL_SETTING' => 'General Setting',
    'LBL_FIELDS_IN_ITEMS_BLOCK' => 'Fields in Items Block',
    'LBL_SELECT_VISIBLE_FIELDS' => 'Select Visible Fields',
    'LBL_CONVERSIONS' => 'Conversions',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Set how the items are copied when a document is created from another document. The action can be hidden. The modal lets the user review the items and the listed fields of the new document before it is created.',
    'LBL_CONVERSION' => 'Conversion',
    'LBL_CONVERSION_USE_MODAL' => 'Review in modal',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Editable item fields',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Fields of the new document',
    'LBL_NO_CONVERSIONS' => 'No conversions are registered.',
    'LBL_CONVERSION_MAPPING' => 'Field mapping',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Edit',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Field mapping: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Fields with the same name are copied automatically. Add a row to copy a different field, or choose "Not copied" to leave the field empty in the new document.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'To %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'From %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Add mapping',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Not copied',
    'LBL_PRODUCT_BLOCK' => 'Product block',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Product block type',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Standard product block',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Items are added and edited in the detail view of the record, with all item fields, discounts, taxes and price books.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Simplified product block',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Items are added and edited in the edit view of the record. Only item name, quantity, unit, price and total are shown, the detail view is read-only.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'The simplified product block has its own fixed columns, so the fields of the items cannot be changed while it is on. Switch to the standard product block to change them.',
];
$jsLanguageStrings = [
    'JS_PRODUCT_BLOCK_SAVED' => 'Product block setting saved',
    'JS_CONVERSIONS_SAVED' => 'Conversion settings saved',
];
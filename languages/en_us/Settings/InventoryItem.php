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
    'LBL_DISCOUNTS' => 'Discounts',
    'LBL_DISCOUNT_MODULES' => 'Documents with automatic discounts',
    'LBL_DISCOUNT_HELP' => 'The percentages are defined in the records of the modules Discounts and Discount exceptions, which are assigned to organizations. Automatic discounts are offered for new items and changed products; saved documents change only after a recalculation.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Invalid discount settings.',
    'LBL_DISCOUNT_DOCUMENT' => 'Document',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Locked states',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'The document has no status field.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'In a locked status the automatic discounts of the existing items are not recalculated: the document has no Recalculate automatic discounts button and an account change does not offer the recalculation. New items still get the automatic discount.',
    'LBL_ROLE_LIMITS' => 'Role limits',
    'LBL_ROLE_LIMITS_HELP' => 'Own limit: the discount a user of the role gives without an approval. Approves up to: the discount a user of the role approves for users of the roles below. A request goes to the nearest parent role of the requester that approves all items over the limit and has an active user; when there is none, the approvers of the approval rule decide. A role without its own settings inherits them from its parent role.',
    'LBL_ROLE' => 'Role',
    'LBL_ROLE_OWN_LIMIT' => 'Own limit',
    'LBL_ROLE_APPROVE_LIMIT' => 'Approves up to',
    'LBL_ROLE_SETTINGS_SOURCE' => 'Settings',
    'LBL_ROLE_OWN_NONE' => 'Automatic discount only',
    'LBL_ROLE_OWN_MATRIX' => 'Maximum discount',
    'LBL_ROLE_OWN_MATRIX_PLUS' => 'Maximum discount +',
    'LBL_ROLE_APPROVE_NO' => 'Does not approve',
    'LBL_ROLE_APPROVE_MATRIX_PLUS' => 'Maximum discount +',
    'LBL_ROLE_APPROVE_UNLIMITED' => 'Unlimited',
    'LBL_ROLE_PERCENTAGE_POINTS' => 'pp',
    'LBL_ROLE_OWN_SETTINGS' => 'Own settings',
    'LBL_ROLE_RESET' => 'Inherit from the parent role',
    'LBL_ROLE_INHERITS_FROM' => 'inherits from %s',
    'LBL_ROLE_INHERITS_FROM_PARENT' => 'inherits from the parent role after saving',
    'LBL_ROLE_DEFAULT' => 'default (maximum discount, does not approve)',
];
$jsLanguageStrings = [
    'JS_PRODUCT_BLOCK_SAVED' => 'Product block setting saved',
    'JS_CONVERSIONS_SAVED' => 'Conversion settings saved',
    'JS_DISCOUNTS_SAVED' => 'Discount settings saved',
    'JS_DISCOUNT_INVALID_PERCENT' => 'Enter a percentage between 0 and 100.',
    'JS_ROLE_LIMITS_SAVED' => 'Role limits saved',
];
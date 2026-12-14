<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'Approvals' => 'Approvals',
    'LBL_APPROVALS' => 'Approvals',
    'LBL_APPROVALS_DESCRIPTION' => 'Approval of quotes, orders and invoices before they are sent',
    'LBL_APPROVALS_INTRO' => 'Set for each module which documents need an approval, who approves them and what is not available until the approval.',
    'LBL_MODULE' => 'Module',
    'LBL_STATUS' => 'Status',
    'LBL_ACTIVE' => 'Active',
    'LBL_INACTIVE' => 'Inactive',
    'LBL_EDIT' => 'Edit',
    'LBL_SAVE' => 'Save',
    'LBL_CANCEL' => 'Cancel',
    'LBL_HOW_IT_WORKS' => 'How it works',
    'LBL_HOW_IT_WORKS_1' => 'The user prepares the document; until it is approved, the actions selected for "Not approved" (for example PDF, e-mail, creating an order) are not available.',
    'LBL_HOW_IT_WORKS_2' => 'When the document is moved to a status that starts the approval, the check runs. Within the rule the document is approved automatically.',
    'LBL_HOW_IT_WORKS_3' => 'Otherwise an approval request is created and the approvers get an e-mail. They approve or reject it with the button in the detail of the document.',
    'LBL_HOW_IT_WORKS_4' => 'A change of items, prices, currency or partner after the approval cancels it and the document is checked again.',
    'LBL_SECTION_BASIC' => 'Basic settings',
    'LBL_RULE_ACTIVE' => 'Approvals are active for this module',
    'LBL_VALID_FROM' => 'Applies to records created from',
    'LBL_VALID_FROM_INFO' => 'Older records are not checked, so documents already sent keep working.',
    'LBL_APPROVERS' => 'Approvers',
    'LBL_APPROVERS_INFO' => 'Any of the selected users can approve. Administrators approve only when they are selected.',
    'LBL_NOTIFY' => 'Send e-mails about requests and decisions',
    'LBL_SECTION_STATUS' => 'Status values',
    'LBL_SECTION_STATUS_INFO' => 'The approval follows the status of the record. A record in a status that needs an approval and without a valid approval is checked when it is saved.',
    'LBL_STATUS_FIELD' => 'Status field',
    'LBL_TRIGGER_VALUES' => 'Status that starts the approval',
    'LBL_TRIGGER_VALUES_INFO' => 'A record approved automatically in this status moves to the status after approval.',
    'LBL_REQUIRED_VALUES' => 'Other status values that need an approval',
    'LBL_REQUIRED_VALUES_INFO' => 'For example "Sent", "Accepted". Covers copies, imports and direct status changes. The starting, waiting and approved values are added automatically.',
    'LBL_PENDING_VALUE' => 'Status while waiting',
    'LBL_PENDING_VALUE_INFO' => 'Set when a request is created.',
    'LBL_APPROVED_VALUE' => 'Status after approval',
    'LBL_APPROVED_VALUE_INFO' => 'Set when the request is approved.',
    'LBL_REJECTED_VALUE' => 'Status after rejection',
    'LBL_REJECTED_VALUE_INFO' => 'Set when the request is rejected or withdrawn; the record returns to preparation. Required.',
    'LBL_KEEP_STATUS' => 'Keep the status',
    'LBL_SECTION_CHECK' => 'When an approval is needed',
    'LBL_CHECK' => 'Check',
    'LBL_CHECK_INFO' => 'Without a need for approval the record is approved automatically.',
    'LBL_CHECK_ALWAYS' => 'Always',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Item discount over the limit',
    'LBL_ITEM_DISCOUNT_INFO' => 'The discount of an item is compared with the price list price of the product; it includes a lowered unit price and the overall discount.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'The limit of an item is the maximum discount (max. %) of its cell in the discount matrix; an exception or a promotion with a higher discount raises it. An item without a maximum and without an exception is not checked, and documents of modules without automatic discounts are not checked at all.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Set the limits in the discount matrix',
    'LBL_ZERO_PRICE_INFO' => 'Products without a price list price (price on request) are never checked.',
    'LBL_SECTION_RESTRICTIONS' => 'Not available in the phases of approval',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'Checked actions are not available to anyone (administrators included) in the phase. The restrictions are shown in the detail of the record.',
    'LBL_ACTION' => 'Action',
    'LBL_ERROR_STATUS_FIELD' => 'Select the status field.',
    'LBL_ERROR_REJECTED_VALUE' => 'Select the status after rejection; it must not need an approval.',
    'LBL_INITIAL_VALUE' => 'Status of new records and copies',
    'LBL_INITIAL_VALUE_INFO' => 'A new record and a copy start in this status; another status is neither offered nor saved on creation.',
    'LBL_ANY_STATUS' => 'Any status',
    'LBL_CONVERT_VALUES' => 'Create another document only in status',
    'LBL_CONVERT_VALUES_INFO' => 'An approved record can be converted to another document (e.g. a sales order) only in these statuses. Empty = right after the approval.',
    'LBL_SYSTEM_VALUES_INFO' => 'The status while waiting and the status after approval are set by the approval process; users cannot choose them. Statuses that need an approval can be set only when the document has products.',
    'LBL_ERROR_INITIAL_VALUE' => 'The status of new records must not need an approval.',
    'LBL_ERROR_APPROVERS' => 'Select at least one approver.',
];

$jsLanguageStrings = [];

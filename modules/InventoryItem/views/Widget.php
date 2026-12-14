<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class InventoryItem_Widget_View extends Core_Widget_View
{
    public function __construct()
    {
        parent::__construct();
        $this->exposeMethod('showItems');
        $this->exposeMethod('showAccountDiscounts');
    }

    /**
     * Accounts summary widget "Discounts": the discount group of the account and the discounts it gets today
     * (InventoryItem_Discount_Model::getAccountOverview()). Record permissions are checked by requiresPermission().
     *
     * @param Vtiger_Request $request sourceModule = Accounts, sourceRecord = account id
     *
     * @return string
     * @throws Exception
     */
    public function showAccountDiscounts(Vtiger_Request $request): string
    {
        $accountId = (int)$request->get('sourceRecord');

        if ('Accounts' !== $request->get('sourceModule') || 'Accounts' !== getSalesEntityType($accountId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        $available = InventoryItem_Discount_Model::hasAccountOverview();
        $overview = $available ? InventoryItem_Discount_Model::getAccountOverview($accountId) : ['group' => '', 'rows' => []];
        $rows = [];

        foreach ($overview['rows'] as $row) {
            $rows[] = [
                'target_label' => decode_html($row['target_label']),
                'discount'     => InventoryItem_SimplifiedItems_Model::formatPercentForUser($row['discount']) . ' %',
                'source_label' => $this->getAccountDiscountSourceLabel($row),
                'note'         => decode_html($row['note']),
                'scope'        => $row['scope'],
            ];
        }

        $exceptionUrl = '';

        if ($available && InventoryItem_Discount_Model::isExceptionManagementPermitted()) {
            $exceptionUrl = 'index.php?module=InventoryItem&parent=Settings&view=Index&tab=discounts&exception_scope=account&exception_account=' . $accountId;
        }

        $viewer = $this->getViewer($request);
        $viewer->assign('MODULE', 'InventoryItem');
        $viewer->assign('ACCOUNT_DISCOUNT_GROUP_LABEL', InventoryItem_Discount_Model::getAccountFieldLabel());
        $viewer->assign('ACCOUNT_DISCOUNT_GROUP', decode_html($overview['group']));
        $viewer->assign('ACCOUNT_DISCOUNT_ROWS', $rows);
        $viewer->assign('ACCOUNT_DISCOUNT_EXCEPTION_URL', $exceptionUrl);

        return $viewer->view('AccountDiscountsWidget.tpl', 'InventoryItem', true);
    }

    /**
     * @param array $row row of InventoryItem_Discount_Model::getAccountOverview()
     *
     * @return string the source label, with "from <quantity>" for a minimum quantity and "until <date>" (user's date
     *                format) for a limited validity, e.g. "Promotion, until 31.12.2026"
     */
    protected function getAccountDiscountSourceLabel(array $row): string
    {
        $parts = [decode_html($row['source_label'])];

        if (!empty($row['min_quantity'])) {
            $parts[] = vtranslate('LBL_ACCOUNT_DISCOUNTS_FROM_QUANTITY', 'InventoryItem', Settings_InventoryItem_DiscountExceptions_View::formatQuantity((float)$row['min_quantity']));
        }

        if (!empty($row['valid_to'])) {
            $parts[] = vtranslate('LBL_ACCOUNT_DISCOUNTS_UNTIL', 'InventoryItem', DateTimeField::convertToUserFormat($row['valid_to']));
        }

        return implode(', ', $parts);
    }

    public function showItems(Vtiger_Request $request): string
    {
        global $current_user;
        $recordId = (int)$request->get('sourceRecord');
        $sourceModule = $request->get('sourceModule');
        $entityRecordModel = Vtiger_Record_Model::getInstanceById($recordId, $sourceModule);
        $items = InventoryItem_Utils_Helper::fetchItems($recordId);
        $adjustment = $entityRecordModel->get('adjustment');

        if (empty($adjustment)) {
            $adjustment = 0.0;
        }

        $viewer = $this->getViewer($request);
        $viewer->assign('ITEMS', $items);
        $viewer->assign('MODULE', 'InventoryItem');
        $viewer->assign('FOR_RECORD', $recordId);
        $viewer->assign('FOR_MODULE', $sourceModule);
        $viewer->assign('ENTITY_MODEL', $entityRecordModel);
        $viewer->assign('PRICE_WITHOUT_VAT_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('price_after_overall_discount', $current_user));
        $viewer->assign('VAT_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('tax_amount', $current_user));
        $viewer->assign('PRICE_TOTAL_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('price_total', $current_user));
        $viewer->assign('ADJUSTMENT', number_format($adjustment, 2));
        $viewer->assign('ADJUSTMENT_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('adjustment', $current_user, true));
        $viewer->assign('GRAND_TOTAL_DISPLAY', $entityRecordModel->getCurrencyDisplayValue('grand_total', $current_user));
        $viewer->assign('MARGIN_COMBINED', $entityRecordModel->get('margin_combined'));

        Core_Modifiers_Model::modifyForClass(get_class($this), 'showItems', $sourceModule, $viewer, $request);

        if (InventoryItem_Module_Model::isSimplifiedBlock()) {
            $viewer->assign('SIMPLIFIED_ITEMS', InventoryItem_SimplifiedItems_Model::getDisplayRows($recordId));
            InventoryItem_SimplifiedItems_Model::assignCommon($viewer);
            InventoryItem_SimplifiedItems_Model::assignCurrency($viewer, $entityRecordModel);

            return $viewer->view('SimplifiedItemsWidget.tpl', 'InventoryItem', true);
        }

        return $viewer->view('ItemsWidget.tpl', 'InventoryItem', true);
    }
}

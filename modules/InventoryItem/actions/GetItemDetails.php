<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class InventoryItem_GetItemDetails_Action extends Core_Controller_Action
{
    /**
     * @inheritDoc
     */
    public function requiresPermission(Vtiger_Request $request): array
    {
        $permissions = parent::requiresPermission($request);
        $permissions[] = ['module_parameter' => 'sourceModule', 'action' => 'DetailView'];

        return $permissions;
    }

    /**
     * @inheritDoc
     */
    function process(Vtiger_Request $request)
    {
        $decimalPlaces = getCurrencyDecimalPlaces();
        $currencyId = $request->get('currency_id');
        $priceBookId = $request->get('pricebookid');
        $idList = $request->get('idlist');

        if (!$idList) {
            $recordId = $request->get('record');
            $idList = [$recordId];
        }

        $namesList = $purchaseCostsList = $taxesList = $listPricesList = $unit = [];
        $descriptionsList = $quantitiesList = $imageSourcesList = $productIdsList = [];
        $setPriceBookId = [];

        foreach ($idList as $id) {
            $recordModel = Vtiger_Record_Model::getInstanceById($id);

            $taxesList[$id] = InventoryItem_Utils_Helper::getTaxesForProduct($id);
            $namesList[$id] = decode_html($recordModel->getName());
            $descriptionsList[$id] = decode_html($recordModel->get('description'));

            $priceData = InventoryItem_Utils_Helper::decideItemPriceAndPriceBook((int)$id, (int)$currencyId, (int)$priceBookId);
            $listPricesList[$id] = $priceData['price'];
            $setPriceBookId[$id] = $priceData['priceBookId'];
            $itemCurrencyId = $recordModel->fetchCurrencyId();

            if ($itemCurrencyId == $currencyId) {
                $purchaseCostsList[$id] = round((float)$recordModel->get('purchase_cost'), $decimalPlaces);
            } else {
                $currenciesConversionTable = InventoryItem_Utils_Helper::getCurrenciesConversionTable();
                $toBaseCurrency = 1 / $currenciesConversionTable[$itemCurrencyId];
                $toNewCurrency = $toBaseCurrency * $currenciesConversionTable[$currencyId];
                $purchaseCostsList[$id] = round((float)$recordModel->get('purchase_cost') * (float)$toNewCurrency, $decimalPlaces);
            }

            if ($recordModel->getModuleName() === 'Products') {
                $productIdsList[] = $id;
                $unit[$id] = InventoryItem_Utils_Helper::getUnitLabel((string)$recordModel->get('usageunit'), 'Products');
            } elseif ($recordModel->getModuleName() === 'Services') {
                $unit[$id] = InventoryItem_Utils_Helper::getUnitLabel((string)$recordModel->get('service_usageunit'), 'Services');
            }
        }

        if ($productIdsList) {
            $imageDetailsList = Products_Record_Model::getProductsImageDetails($productIdsList);

            foreach ($imageDetailsList as $productId => $imageDetails) {
                $imageSourcesList[$productId] = Core_Storage_Model::getInstance()->getAttachmentPublicUrl(
                    (int)$imageDetails[0]['id'],
                    (string)$imageDetails[0]['name'],
                );
            }
        }

        $decimals = InventoryItem_Utils_Helper::fetchDecimals();
        $discountAccountId = $this->getDiscountAccountId($request);
        // The posted quantity of the item being edited (volume discounts; returned as the quantity), otherwise 1; the exceptions are valid on the date of the document
        $discountQuantity = $this->getDiscountQuantity($request);
        $discountDate = null === $discountAccountId ? '' : InventoryItem_Discount_Model::getDocumentDate($this->getDiscountParentId($request), $request);
        $info = [];

        foreach ($idList as $id) {
            $resultData = [
                'id'              => $id,
                'name'            => $namesList[$id],
                'quantity'        => number_format($discountQuantity, $decimals['quantity'], '.', ''),
                'taxes'           => $taxesList[$id],
                'listprice'       => number_format($listPricesList[$id], $decimals['price'], '.', ''),
                'purchaseCost'    => $request->get('sourceModule') === 'PurchaseOrder' ? number_format(
                    $purchaseCostsList[$id],
                    $decimals['price'],
                    '.',
                    ''
                ) : $purchaseCostsList[$id],
                'description'     => $descriptionsList[$id],
                'quantityInStock' => $quantitiesList[$id] ?? '',
                'imageSource'     => $imageSourcesList[$id] ?? '',
                'unit'            => $unit[$id],
                'pricebookid'     => $setPriceBookId[$id],
            ];

            if (null !== $discountAccountId) {
                $resultData += InventoryItem_Discount_Model::getItemDetails((int)$id, $discountAccountId, (string)$request->get('sourceModule'), $discountQuantity, $discountDate);
            }

            $info[] = [$id => $resultData];
        }

        $response = new Vtiger_Response();
        $response->setResult($info);
        $response->emit();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return float the posted `quantity` (a decimal point or comma, no grouping) of the item for the automatic discount;
     *               1 when it is missing, empty or not a positive number
     */
    protected function getDiscountQuantity(Vtiger_Request $request): float
    {
        $quantity = str_replace(',', '.', trim((string)$request->get('quantity')));

        return is_numeric($quantity) && (float)$quantity > 0 ? (float)$quantity : 1.0;
    }

    /**
     * Account for the automatic discount: the posted `account_id` (edit view, also a document not saved yet), otherwise
     * the account of the saved document `source_record`. Records the user cannot view are not used.
     *
     * @param Vtiger_Request $request
     *
     * @return int|null null when the request does not identify the document (no `sourceModule`, or neither `account_id`
     *                  nor `source_record`), so the item data has no automatic discount keys
     */
    protected function getDiscountAccountId(Vtiger_Request $request): ?int
    {
        $parentModule = (string)$request->get('sourceModule');
        $parentId = (int)$request->get('source_record');

        if ('' === $parentModule || (!$parentId && !$request->has(InventoryItem_Discount_Model::PARENT_ACCOUNT_FIELD))) {
            return null;
        }

        $parentId = $this->getDiscountParentId($request);

        $accountId = InventoryItem_Discount_Model::getAccountIdForRequest($request, $parentId);

        if ($accountId && !Users_Privileges_Model::isPermitted('Accounts', 'DetailView', $accountId)) {
            return 0;
        }

        return $accountId;
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return int the saved document `source_record` when it is a record of `sourceModule` the user can view; 0 otherwise
     */
    protected function getDiscountParentId(Vtiger_Request $request): int
    {
        $parentModule = (string)$request->get('sourceModule');
        $parentId = (int)$request->get('source_record');

        if ($parentId && (getSalesEntityType($parentId) !== $parentModule || !Users_Privileges_Model::isPermitted($parentModule, 'DetailView', $parentId))) {
            return 0;
        }

        return $parentId;
    }
}

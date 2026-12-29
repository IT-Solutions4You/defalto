<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Discounts of an account for the Accounts summary widget: the assigned discount and exception with their rows.
 */
class InventoryItem_DiscountAccountOverview_Model
{
    /**
     * @param int    $accountId
     * @param string $date Y-m-d; '' = today
     *
     * @return array ['records' => list of assigned records (getAssignedRecord()), 'rows' => list of ['target_label',
     *               'discount' (float), 'source_label', 'min_quantity' (float|null), 'valid_to' (Y-m-d|null), 'scope'
     *               ('exception' or 'discount')]]; first the exceptions valid on the date, then the categories, the other items last
     */
    public static function getAccountOverview(int $accountId, string $date = ''): array
    {
        $date = InventoryItem_DiscountDocument_Model::getNormalizedDate($date) ?: InventoryItem_DiscountDocument_Model::getToday();
        $discountId = InventoryItem_DiscountResolver_Model::getAssignedId($accountId, 'Discounts');
        $exceptionId = InventoryItem_DiscountResolver_Model::getAssignedId($accountId, 'DiscountExceptions');

        return [
            'records' => [
                self::getAssignedRecord($discountId, 'Discounts'),
                self::getAssignedRecord($exceptionId, 'DiscountExceptions'),
            ],
            'rows'    => array_merge(
                $exceptionId ? self::getExceptionRows($exceptionId, $date) : [],
                $discountId ? self::getDiscountRows($discountId) : []
            ),
        ];
    }

    /**
     * @param int    $recordId 0 without an assigned record
     * @param string $module   Discounts or DiscountExceptions
     *
     * @return array ['field_label' => string, 'name' => string ('' without a record), 'url' => string ('' without a
     *               permission to see the record)]
     */
    protected static function getAssignedRecord(int $recordId, string $module): array
    {
        $isViewable = $recordId > 0 && Users_Privileges_Model::isPermitted($module, 'DetailView', $recordId);

        return [
            'field_label' => vtranslate('SINGLE_' . $module, $module),
            'name'        => $recordId > 0 ? InventoryItem_DiscountRecord_Model::getRecordLabel($recordId, $module) : '',
            'url'         => $isViewable ? 'index.php?module=' . $module . '&view=Detail&record=' . $recordId . '&mode=showDefinition' : '',
        ];
    }

    /**
     * @param int    $exceptionId
     * @param string $date Y-m-d
     *
     * @return array rows of getAccountOverview()
     */
    protected static function getExceptionRows(int $exceptionId, string $date): array
    {
        $rows = [];

        foreach (DiscountExceptions_Item_Model::getInstance()->getRows($exceptionId) as $row) {
            if (DiscountExceptions_Item_Model::isValidOn($row, $date)) {
                $rows[] = [
                    'target_label' => DiscountExceptions_Item_Model::getRowLabel($row),
                    'discount'     => $row['discount'],
                    'source_label' => vtranslate('SINGLE_DiscountExceptions', 'DiscountExceptions'),
                    'min_quantity' => $row['min_quantity'],
                    'valid_to'     => $row['valid_to'],
                    'scope'        => 'exception',
                ];
            }
        }

        return $rows;
    }

    /**
     * @param int $discountId
     *
     * @return array rows of getAccountOverview()
     */
    protected static function getDiscountRows(int $discountId): array
    {
        $rows = [];
        $otherRows = [];

        foreach (Discounts_Definition_Model::getInstance()->getRows($discountId) as $row) {
            $overviewRow = [
                'target_label' => Discounts_Definition_Model::getRowLabel($row),
                'discount'     => $row['discount'],
                'source_label' => vtranslate('SINGLE_Discounts', 'Discounts'),
                'min_quantity' => null,
                'valid_to'     => null,
                'scope'        => 'discount',
            ];

            if (Discounts_Definition_Model::OTHER_CATEGORY === $row['category']) {
                $otherRows[] = $overviewRow;
            } else {
                $rows[] = $overviewRow;
            }
        }

        return array_merge($rows, $otherRows);
    }

    /**
     * @return bool automatic discounts are switched on for a document module and used (the Accounts widget is shown)
     */
    public static function hasAccountOverview(): bool
    {
        return !empty(InventoryItem_DiscountSettings_Model::getEnabledModules()) && InventoryItem_DiscountResolver_Model::isConfigured();
    }

    /**
     * Link handler of the Accounts summary widget (InventoryItem_Install_Model::$registerSummaryWidgets).
     *
     * @param Vtiger_LinkData $linkData
     *
     * @return bool
     */
    public static function isAccountWidgetPermitted(Vtiger_LinkData $linkData): bool
    {
        return self::hasAccountOverview();
    }
}

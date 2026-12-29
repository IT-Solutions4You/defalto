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
 * Decision of the automatic discount of an item from the discount exception and the discount assigned to the account,
 * the discount limit of an item for approvals and the label of a stored decision source.
 */
class InventoryItem_DiscountResolver_Model
{
    /**
     * Sources of a decision (`auto_discount_source`): 'discount:<discount id>|<definition row id>' (row 0 = the discount
     * has no row for the item), 'discountexception:<exception id>|<item row id>' and 'none' (the account has no discount).
     * The ids keep the source valid after a category or a record is renamed.
     */
    public const SOURCE_DISCOUNT = 'discount:';
    public const SOURCE_EXCEPTION = 'discountexception:';
    public const SOURCE_NONE = 'none';

    /**
     * Fields of the account with the assigned records and the modules of these records.
     */
    public const ACCOUNT_FIELDS = ['Discounts' => 'discountid', 'DiscountExceptions' => 'discountexceptionid'];

    protected static ?bool $configured = null;

    /**
     * @return bool the feature is used: an active discount module has (or had) a record; without it the items keep their
     *              values instead of getting 0 %
     */
    public static function isConfigured(): bool
    {
        if (null === self::$configured) {
            self::$configured = false;

            foreach (array_keys(self::ACCOUNT_FIELDS) as $module) {
                self::$configured = self::$configured || (vtlib_isModuleActive($module) && InventoryItem_DiscountRecord_Model::hasModuleRecord($module));
            }
        }

        return self::$configured;
    }

    /**
     * @param int    $accountId
     * @param string $module    Discounts or DiscountExceptions
     *
     * @return int existing record of the module assigned to the account; 0 without an account, a record or an active module
     */
    public static function getAssignedId(int $accountId, string $module): int
    {
        if ($accountId <= 0 || 'Accounts' !== InventoryItem_DiscountRecord_Model::getRecordModule($accountId) || !vtlib_isModuleActive($module)) {
            return 0;
        }

        $recordId = (int)InventoryItem_DiscountRecord_Model::getRecordFieldValue($accountId, 'Accounts', self::ACCOUNT_FIELDS[$module]);

        return $recordId > 0 && $module === InventoryItem_DiscountRecord_Model::getRecordModule($recordId) ? $recordId : 0;
    }

    /**
     * Proposes the automatic discount of an item:
     * 1. the row of the product in the exception of the account (valid on $date, $quantity >= min_quantity, the highest
     *    discount), also when it is lower than the discount;
     * 2. the category of the item in the discount of the account;
     * 3. the row of the other items in the discount of the account;
     * 4. otherwise 0 %, so the recalculation after a change of the account removes the discount of the former account.
     *
     * @param int    $productId    product or service of the item
     * @param int    $accountId    account of the parent document
     * @param string $parentModule module of the parent document
     * @param float  $quantity     quantity of the item (minimum quantity of the exceptions)
     * @param string $date         date of the document, Y-m-d (getDocumentDate()); '' = today
     *
     * @return array|null ['discount' => float, 'source' => string (SOURCE_*), 'label' => string, 'max' => float|null
     *                    (the maximum of the discount, raised to the discount of the exception)]; null when automatic discounts do
     *                    not apply at all: suspended, not configured, module not enabled or not a product/service
     */
    public static function decide(int $productId, int $accountId, string $parentModule, float $quantity = 1.0, string $date = ''): ?array
    {
        $candidates = InventoryItem_DiscountSettings_Model::isSuspended() ? null : self::getDecisionCandidates($productId, $accountId, $parentModule, $quantity, $date);

        if (null === $candidates) {
            return null;
        }

        [$discountDecision, $exceptionDecision] = $candidates;

        if (null === $exceptionDecision) {
            return $discountDecision;
        }

        $max = $discountDecision['max'];

        return ['max' => null === $max ? null : max($max, $exceptionDecision['discount'])] + $exceptionDecision;
    }

    /**
     * Candidates of the decision of an item (see decide()), without the suspension of the request.
     *
     * @param int    $productId
     * @param int    $accountId
     * @param string $parentModule
     * @param float  $quantity
     * @param string $date Y-m-d; '' = today
     *
     * @return array|null [decision of the discount (getDiscountDecision()), decision of the exception (getExceptionDecision()) or null];
     *                    null when automatic discounts do not apply
     */
    protected static function getDecisionCandidates(int $productId, int $accountId, string $parentModule, float $quantity, string $date): ?array
    {
        if ($productId <= 0 || !InventoryItem_DiscountSettings_Model::isEnabledForModule($parentModule) || !self::isConfigured()) {
            return null;
        }

        $itemModule = InventoryItem_DiscountRecord_Model::getRecordModule($productId);

        if (!isset(Discounts_Definition_Model::CATEGORY_FIELDS[$itemModule])) {
            return null;
        }

        $date = InventoryItem_DiscountDocument_Model::getNormalizedDate($date) ?: InventoryItem_DiscountDocument_Model::getToday();

        return [
            self::getDiscountDecision($productId, $itemModule, $accountId),
            self::getExceptionDecision($productId, $accountId, $quantity, $date),
        ];
    }

    /**
     * @param int    $productId
     * @param string $itemModule Products or Services
     * @param int    $accountId
     *
     * @return array ['discount', 'source', 'label', 'max']; 0 % without a discount or a row for the item
     */
    protected static function getDiscountDecision(int $productId, string $itemModule, int $accountId): array
    {
        $discountId = self::getAssignedId($accountId, 'Discounts');

        if (!$discountId) {
            return ['discount' => 0.0, 'source' => self::SOURCE_NONE, 'label' => self::getSourceLabel(self::SOURCE_NONE), 'max' => null];
        }

        $category = InventoryItem_DiscountRecord_Model::getRecordFieldValue($productId, $itemModule, Discounts_Definition_Model::CATEGORY_FIELDS[$itemModule]);
        $row = Discounts_Definition_Model::getInstance()->getItemRow($discountId, $itemModule, $category);

        return [
            'discount' => $row['discount'] ?? 0.0,
            'source'   => sprintf('%s%d|%d', self::SOURCE_DISCOUNT, $discountId, $row['id'] ?? 0),
            'label'    => self::getDiscountLabel($discountId, $row),
            'max'      => $row['max_discount'] ?? null,
        ];
    }

    /**
     * @param int    $productId
     * @param int    $accountId
     * @param float  $quantity
     * @param string $date Y-m-d
     *
     * @return array|null ['discount', 'source', 'label']; null when no exception applies to the item
     */
    protected static function getExceptionDecision(int $productId, int $accountId, float $quantity, string $date): ?array
    {
        $exceptionId = self::getAssignedId($accountId, 'DiscountExceptions');
        $row = $exceptionId ? DiscountExceptions_Item_Model::getInstance()->getItemRow($exceptionId, $productId, $quantity, $date) : null;

        if (null === $row) {
            return null;
        }

        return [
            'discount' => $row['discount'],
            'source'   => sprintf('%s%d|%d', self::SOURCE_EXCEPTION, $exceptionId, $row['id']),
            'label'    => self::getExceptionLabel($exceptionId, $row),
        ];
    }

    /**
     * Discount limit of an item for approvals: the maximum of the row of the item in the discount of the account, raised
     * to the discount of decide() (an exception may give more). Unlike decide() it does not depend on the suspension of
     * the request (import), so a document saved by an import is still checked.
     *
     * @param int    $productId    product or service of the item
     * @param int    $accountId    account of the parent document
     * @param string $parentModule module of the parent document
     * @param float  $quantity     quantity of the item (minimum quantity of the exceptions)
     * @param string $date         date of the document, Y-m-d (getDocumentDate()); '' = today
     *
     * @return array|null ['base' => float (the limit), 'auto' => float (discount of decide()), 'label' => string (source
     *                    of the limit)]; null when nothing is to be checked: automatic discounts do not apply, or the item has no
     *                    maximum and no exception
     */
    public static function getItemLimit(int $productId, int $accountId, string $parentModule, float $quantity, string $date): ?array
    {
        $candidates = self::getDecisionCandidates($productId, $accountId, $parentModule, $quantity, $date);

        if (null === $candidates) {
            return null;
        }

        [$discountDecision, $exceptionDecision] = $candidates;
        $max = $discountDecision['max'];

        if (null === $max && null === $exceptionDecision) {
            return null;
        }

        $auto = $exceptionDecision['discount'] ?? $discountDecision['discount'];
        $isLimitFromException = null !== $exceptionDecision && (null === $max || $auto > $max);

        return [
            'base'  => max((float)$max, $auto),
            'auto'  => $auto,
            'label' => $isLimitFromException ? $exceptionDecision['label'] : $discountDecision['label'],
        ];
    }

    /**
     * @param int        $discountId
     * @param array|null $row        row of Discounts_Definition_Model::getRows()
     *
     * @return string "<discount> × <category>", or the name of the discount without a row
     */
    protected static function getDiscountLabel(int $discountId, ?array $row): string
    {
        $label = InventoryItem_DiscountRecord_Model::getRecordLabel($discountId, 'Discounts');

        return null === $row ? $label : $label . ' × ' . Discounts_Definition_Model::getRowLabel($row);
    }

    /**
     * @param int        $exceptionId
     * @param array|null $row         row of DiscountExceptions_Item_Model::getRows()
     *
     * @return string "<exception> × <product>", or the name of the exception without a row
     */
    protected static function getExceptionLabel(int $exceptionId, ?array $row): string
    {
        $label = InventoryItem_DiscountRecord_Model::getRecordLabel($exceptionId, 'DiscountExceptions');

        return null === $row ? $label : $label . ' × ' . DiscountExceptions_Item_Model::getRowLabel($row);
    }

    /**
     * @param string|null $source stored auto_discount_source
     *
     * @return string the label of decide(); a deleted row leaves only the name of its record; '' for an empty or unknown
     *                source (also for the former formats 'matrix:' and 'exception:', replaced by the next recalculation)
     */
    public static function getSourceLabel(?string $source): string
    {
        $source = decode_html((string)$source);

        if (self::SOURCE_NONE === $source) {
            return vtranslate('LBL_DISCOUNT_SOURCE_NONE', 'InventoryItem');
        }

        if (!preg_match('/^(discount|discountexception):(\d+)\|(\d+)$/', $source, $parts)) {
            return '';
        }

        $recordId = (int)$parts[2];
        $rowId = (int)$parts[3];

        if (self::SOURCE_DISCOUNT === $parts[1] . ':') {
            return self::getDiscountLabel($recordId, Discounts_Definition_Model::getInstance()->getRowById($recordId, $rowId));
        }

        return self::getExceptionLabel($recordId, DiscountExceptions_Item_Model::getInstance()->getRows($recordId)[$rowId] ?? null);
    }
}

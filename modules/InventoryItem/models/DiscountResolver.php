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
 * Decision of the automatic discount of an item from the exceptions and the discount matrix, the discount limit of an
 * item for approvals and the label of a stored decision source.
 */
class InventoryItem_DiscountResolver_Model
{
    /**
     * Prefixes of the source of a decision (`auto_discount_source`).
     */
    public const SOURCE_MATRIX = 'matrix:';
    public const SOURCE_EXCEPTION = 'exception:';

    /**
     * Proposes the automatic discount of an item (PT0040 phase 2 spec "Resolution"):
     * 1. null when the parent module is not enabled or the product is not a Products/Services record;
     * 2. the exceptions that apply (active, valid on $date, $quantity >= min_quantity, matching the account and the item)
     *    in the priority levels account × item, account × category, account × all, group × item, group × category,
     *    group × all, all × item, all × category, all × all: the first non-empty level wins, inside it the highest
     *    discount (on a tie the older exception); an exception wins over the matrix even when it is lower;
     * 3. otherwise the matrix: row × column → row × default → default × column → default × default; when none of these
     *    cells exists the discount is 0 (source = the row and column of the item);
     * 4. otherwise null.
     * A skipped matrix row (skip_rows) blocks the matrix and exceptions on all items; exceptions on its category or on the
     * item still apply. Without an account (0 or not an Accounts record) only exceptions for all customers can apply.
     *
     * @param int    $productId    product or service of the item
     * @param int    $accountId    account of the parent document
     * @param string $parentModule module of the parent document
     * @param float  $quantity     quantity of the item (minimum quantity of the exceptions)
     * @param string $date         date of the document, Y-m-d (getDocumentDate()); '' = today
     *
     * @return array|null ['discount' => float, 'source' => 'matrix:<section>|<row>|<column>' or 'exception:<id>',
     *                    'label' => '<row> × <column>' or getExceptionLabel(), 'max' => float|null (limit: the max of the
     *                    matrix cell; for an exception the higher of the cell max and the exception discount, null when
     *                    the matrix gives no max)]; null when nothing applies
     */
    public static function decide(int $productId, int $accountId, string $parentModule, float $quantity = 1.0, string $date = ''): ?array
    {
        if (InventoryItem_DiscountSettings_Model::isSuspended()) {
            return null;
        }

        $candidates = self::getDecisionCandidates($productId, $accountId, $parentModule, $quantity, $date);

        if (null === $candidates) {
            return null;
        }

        [$matrixDecision, $exception] = $candidates;

        if (null === $exception) {
            return $matrixDecision;
        }

        $matrixMax = $matrixDecision['max'] ?? null;

        return [
            'discount' => $exception['discount'],
            'source'   => self::SOURCE_EXCEPTION . $exception['id'],
            'label'    => InventoryItem_DiscountExceptions_Model::getExceptionLabel($exception),
            'max'      => null === $matrixMax ? null : max($matrixMax, $exception['discount']),
        ];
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
     * @return array|null [matrix decision (getMatrixDecision()) or null, winning exception (getBestException()) or null];
     *                    null when the parent module is not enabled or the product is not a Products/Services record
     */
    protected static function getDecisionCandidates(int $productId, int $accountId, string $parentModule, float $quantity, string $date): ?array
    {
        if (!InventoryItem_DiscountSettings_Model::isEnabledForModule($parentModule) || $productId <= 0) {
            return null;
        }

        $section = InventoryItem_DiscountRecord_Model::getRecordModule($productId);

        if (!isset(InventoryItem_DiscountMatrix_Model::getSectionFieldKeys()[$section])) {
            return null;
        }

        if ($accountId > 0 && 'Accounts' !== InventoryItem_DiscountRecord_Model::getRecordModule($accountId)) {
            $accountId = 0;
        }

        $rowKey = InventoryItem_DiscountMatrix_Model::getMatrixRowKey($productId, $section);
        $matrixDecision = self::getMatrixDecision($section, $rowKey, $accountId);
        $exception = self::getBestException($productId, $section, max(0, $accountId), $quantity, InventoryItem_DiscountDocument_Model::getNormalizedDate($date) ?: InventoryItem_DiscountDocument_Model::getToday(), InventoryItem_DiscountMatrix_Model::isMatrixRowSkipped($section, $rowKey));

        return [$matrixDecision, $exception];
    }

    /**
     * Discount limit of an item for approvals (PT0040 phase 3a): the maximum (max %) of the matrix cell of the item and
     * the account group, raised to the discount of decide() (an exception or a promotion may give more than the cell max).
     * Unlike decide() it does not depend on the suspension of the request (import), so a document saved by an import is
     * still checked.
     *
     * @param int    $productId    product or service of the item
     * @param int    $accountId    account of the parent document
     * @param string $parentModule module of the parent document
     * @param float  $quantity     quantity of the item (minimum quantity of the exceptions)
     * @param string $date         date of the document, Y-m-d (getDocumentDate()); '' = today
     *
     * @return array|null ['base' => float (the limit: max(cell max, auto)), 'auto' => float (discount of decide(), 0
     *                    without a decision), 'label' => string (source of the limit: '<row> × <column>' of the cell, or
     *                    getExceptionLabel() when the exception gives the limit)]; null when nothing is to be checked: the
     *                    module is not enabled, the item is not a product/service, or the cell has no max and no exception applies
     */
    public static function getItemLimit(int $productId, int $accountId, string $parentModule, float $quantity, string $date): ?array
    {
        $candidates = self::getDecisionCandidates($productId, $accountId, $parentModule, $quantity, $date);

        if (null === $candidates) {
            return null;
        }

        [$matrixDecision, $exception] = $candidates;
        $cellMax = $matrixDecision['max'] ?? null;

        if (null === $cellMax && null === $exception) {
            return null;
        }

        $auto = (float)(null !== $exception ? $exception['discount'] : ($matrixDecision['discount'] ?? 0.0));
        $label = self::isLimitFromException($cellMax, $exception) ? InventoryItem_DiscountExceptions_Model::getExceptionLabel($exception) : (string)$matrixDecision['label'];

        return ['base' => max((float)$cellMax, $auto), 'auto' => $auto, 'label' => $label];
    }

    /**
     * @param float|null $cellMax   max of the matrix cell of the item
     * @param array|null $exception winning exception of the item
     *
     * @return bool the exception gives the limit: there is no cell max or the exception discount is higher
     */
    protected static function isLimitFromException(?float $cellMax, ?array $exception): bool
    {
        return null !== $exception && (null === $cellMax || $exception['discount'] > $cellMax);
    }

    /**
     * Decision of the matrix (phase 1 rules).
     *
     * @param string $section
     * @param string $rowKey    getMatrixRowKey()
     * @param int    $accountId a valid account or 0
     *
     * @return array|null ['discount', 'source', 'label', 'max']; null when the matrix is empty, the section has no field,
     *                    there is no account or the row is skipped
     */
    protected static function getMatrixDecision(string $section, string $rowKey, int $accountId): ?array
    {
        if ('' === $rowKey || $accountId <= 0 || InventoryItem_DiscountMatrix_Model::isMatrixEmpty() || InventoryItem_DiscountMatrix_Model::isMatrixRowSkipped($section, $rowKey)) {
            return null;
        }

        $columnValue = InventoryItem_DiscountMatrix_Model::getAccountGroup($accountId);
        $columnKey = InventoryItem_DiscountMatrix_Model::isMatrixKey($columnValue) ? $columnValue : InventoryItem_DiscountMatrix_Model::DEFAULT_KEY;
        $cell = InventoryItem_DiscountMatrix_Model::getMatrixCell($section, $rowKey, $columnKey);
        $discount = 0.0;
        $max = null;

        if (null !== $cell) {
            [$rowKey, $columnKey] = [$cell['row'], $cell['column']];
            $discount = (float)$cell['auto'];
            $max = $cell['max'];
        }

        return [
            'discount' => $discount,
            'source'   => sprintf('%s%s|%s|%s', self::SOURCE_MATRIX, $section, $rowKey, $columnKey),
            'label'    => InventoryItem_DiscountMatrix_Model::getKeyLabel($rowKey, $section) . ' × ' . InventoryItem_DiscountMatrix_Model::getKeyLabel($columnKey, 'Accounts'),
            'max'      => null === $max ? null : (float)$max,
        ];
    }

    /**
     * @param int    $productId
     * @param string $section    Products or Services
     * @param int    $accountId  a valid account or 0
     * @param float  $quantity
     * @param string $date       Y-m-d
     * @param bool   $rowSkipped the matrix row of the item is skipped: exceptions on all items do not apply
     *
     * @return array|null the winning exception (see decide())
     */
    protected static function getBestException(int $productId, string $section, int $accountId, float $quantity, string $date, bool $rowSkipped): ?array
    {
        $fieldName = InventoryItem_DiscountMatrix_Model::getMatrix()[InventoryItem_DiscountMatrix_Model::getSectionFieldKeys()[$section]];
        $category = '' === $fieldName ? '' : InventoryItem_DiscountRecord_Model::getRecordFieldValue($productId, $section, $fieldName);
        $group = InventoryItem_DiscountMatrix_Model::getAccountGroup($accountId);
        $best = null;
        $bestLevel = PHP_INT_MAX;

        foreach (InventoryItem_DiscountExceptions_Model::getExceptions(['active' => true, 'date' => $date]) as $exception) {
            $scopeRank = InventoryItem_DiscountExceptions_Model::getExceptionScopeRank($exception, $accountId, $group);
            $targetRank = InventoryItem_DiscountExceptions_Model::getExceptionTargetRank($exception, $productId, $section, $category, $rowSkipped);

            if (null === $scopeRank || null === $targetRank || !InventoryItem_DiscountExceptions_Model::isExceptionQuantityMet($exception, $quantity)) {
                continue;
            }

            $level = $scopeRank * count(InventoryItem_DiscountExceptions_Model::EXCEPTION_TARGETS) + $targetRank;

            if ($level < $bestLevel || ($level === $bestLevel && $exception['discount'] > $best['discount'])) {
                $best = $exception;
                $bestLevel = $level;
            }
        }

        return $best;
    }

    /**
     * @param string|null $source stored auto_discount_source: 'matrix:<section>|<row>|<column>' or 'exception:<id>'
     *
     * @return string the label of decide(): '<row> × <column>' or getExceptionLabel(); for a deleted exception
     *                "Exception #<id>"; '' for an empty or unknown source
     */
    public static function getSourceLabel(?string $source): string
    {
        $source = decode_html((string)$source);

        if (str_starts_with($source, self::SOURCE_EXCEPTION)) {
            $id = substr($source, strlen(self::SOURCE_EXCEPTION));

            if (!ctype_digit($id)) {
                return '';
            }

            $exception = InventoryItem_DiscountExceptions_Model::getException((int)$id);

            return null === $exception ? sprintf('%s #%d', vtranslate('LBL_DISCOUNT_SOURCE_EXCEPTION', 'InventoryItem'), $id) : InventoryItem_DiscountExceptions_Model::getExceptionLabel($exception);
        }

        if (!str_starts_with($source, self::SOURCE_MATRIX)) {
            return '';
        }

        $parts = explode('|', substr($source, strlen(self::SOURCE_MATRIX)), 3);

        if (3 !== count($parts)) {
            return '';
        }

        [$section, $rowKey, $columnKey] = $parts;

        return InventoryItem_DiscountMatrix_Model::getKeyLabel($rowKey, $section) . ' × ' . InventoryItem_DiscountMatrix_Model::getKeyLabel($columnKey, 'Accounts');
    }
}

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
 * Discounts of an account for the Accounts summary widget (exceptions and matrix rows) and the permissions of the widget
 * and of the exception management link.
 */
class InventoryItem_DiscountAccountOverview_Model
{
    /**
     * Discounts of an account for the Accounts widget: its discount group, for each matrix row the cell decide() would use
     * for the account (getMatrixCell(): row × column, row × default, default × column, default × default) when its
     * automatic discount is non-zero (the default row included, skipped rows left out, both sections) and the active
     * exceptions valid for the account on the date.
     *
     * @param int    $accountId
     * @param string $date Y-m-d; '' = today
     *
     * @return array ['group' => translated group value ('' without one), 'rows' => list of ['target_label', 'discount'
     *               (float), 'source_label', 'min_quantity' (float|null), 'valid_to' (Y-m-d|null), 'valid_from', 'source'
     *               ('matrix:…' or 'exception:<id>'), 'scope' ('matrix', 'account', 'group' or 'all'), 'note']]; the
     *               exceptions first in their priority order (higher discount first inside a level), then the matrix
     */
    public static function getAccountOverview(int $accountId, string $date = ''): array
    {
        $accountId = $accountId > 0 && 'Accounts' === InventoryItem_DiscountRecord_Model::getRecordModule($accountId) ? $accountId : 0;
        $group = InventoryItem_DiscountMatrix_Model::getAccountGroup($accountId);
        $exceptions = InventoryItem_DiscountExceptions_Model::getExceptions(['active' => true, 'account_id' => $accountId, 'date' => InventoryItem_DiscountDocument_Model::getNormalizedDate($date) ?: InventoryItem_DiscountDocument_Model::getToday()]);
        $rank = static fn(array $exception) => [
            array_search($exception['scope'], InventoryItem_DiscountExceptions_Model::EXCEPTION_SCOPES, true),
            array_search($exception['target'], InventoryItem_DiscountExceptions_Model::EXCEPTION_TARGETS, true),
            -$exception['discount'],
            $exception['id'],
        ];
        usort($exceptions, static fn(array $a, array $b) => $rank($a) <=> $rank($b));
        $rows = [];

        foreach ($exceptions as $exception) {
            $rows[] = [
                'target_label' => InventoryItem_DiscountExceptions_Model::getExceptionTargetLabel($exception),
                'discount'     => $exception['discount'],
                'source_label' => InventoryItem_DiscountExceptions_Model::getExceptionSourceLabel($exception),
                'min_quantity' => $exception['min_quantity'],
                'valid_to'     => $exception['valid_to'],
                'valid_from'   => $exception['valid_from'],
                'source'       => InventoryItem_DiscountResolver_Model::SOURCE_EXCEPTION . $exception['id'],
                'scope'        => $exception['scope'],
                'note'         => $exception['note'],
            ];
        }

        return [
            'group' => '' === $group ? '' : vtranslate($group, 'Accounts'),
            'rows'  => array_merge($rows, self::getAccountMatrixRows($accountId, $group)),
        ];
    }

    /**
     * @param int    $accountId a valid account or 0
     * @param string $group     getAccountGroup() of the account
     *
     * @return array rows of getAccountOverview() for the matrix
     */
    protected static function getAccountMatrixRows(int $accountId, string $group): array
    {
        $rows = [];

        if ($accountId <= 0 || InventoryItem_DiscountMatrix_Model::isMatrixEmpty()) {
            return $rows;
        }

        $matrix = InventoryItem_DiscountMatrix_Model::getMatrix();
        $columnKey = InventoryItem_DiscountMatrix_Model::isMatrixKey($group) ? $group : InventoryItem_DiscountMatrix_Model::DEFAULT_KEY;

        foreach (InventoryItem_DiscountMatrix_Model::getSectionFieldKeys() as $section => $fieldKey) {
            if ('' === $matrix[$fieldKey]) {
                continue;
            }

            foreach (array_keys($matrix['cells'][$section]) as $rowKey) {
                $rowKey = (string)$rowKey;

                if (in_array($rowKey, $matrix['skip_rows'][$section], true)) {
                    continue;
                }

                $cell = InventoryItem_DiscountMatrix_Model::getMatrixCell($section, $rowKey, $columnKey);

                if (null === $cell || $cell['auto'] < InventoryItem_DiscountApplier_Model::DISCOUNT_TOLERANCE) {
                    continue;
                }

                $rows[] = [
                    'target_label' => InventoryItem_DiscountMatrix_Model::DEFAULT_KEY === $rowKey ? vtranslate('LBL_DISCOUNT_TARGET_OTHER_' . strtoupper($section), 'InventoryItem') : vtranslate($rowKey, $section),
                    'discount'     => $cell['auto'],
                    'source_label' => vtranslate('LBL_DISCOUNT_SOURCE_MATRIX', 'InventoryItem'),
                    'min_quantity' => null,
                    'valid_to'     => null,
                    'valid_from'   => null,
                    'source'       => sprintf('%s%s|%s|%s', InventoryItem_DiscountResolver_Model::SOURCE_MATRIX, $section, $cell['row'], $cell['column']),
                    'scope'        => 'matrix',
                    'note'         => '',
                ];
            }
        }

        return $rows;
    }

    /**
     * @return string translated label of the matrix account field (the discount group field); '' when the matrix has none
     */
    public static function getAccountFieldLabel(): string
    {
        $fieldName = InventoryItem_DiscountMatrix_Model::getMatrix()['account_field'];
        $fieldModel = '' === $fieldName ? false : Vtiger_Field_Model::getInstance($fieldName, Vtiger_Module_Model::getInstance('Accounts'));

        return $fieldModel ? vtranslate($fieldModel->get('label'), 'Accounts') : '';
    }

    /**
     * @return bool automatic discounts are switched on for a document module and the matrix or an active exception is
     *              configured (the Accounts widget is shown)
     */
    public static function hasAccountOverview(): bool
    {
        return !empty(InventoryItem_DiscountSettings_Model::getEnabledModules()) && (!InventoryItem_DiscountMatrix_Model::isMatrixEmpty() || !empty(InventoryItem_DiscountExceptions_Model::getExceptions(['active' => true])));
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

    /**
     * @return bool the current user may manage the discount exceptions (Settings > Inventory Items is admin only)
     */
    public static function isExceptionManagementPermitted(): bool
    {
        return Users_Record_Model::getCurrentUserModel()->isAdminUser();
    }
}

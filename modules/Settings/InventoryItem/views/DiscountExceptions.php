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
 * List of the discount exceptions on the Discounts tab. Rendered inside Index.tpl and again by ajax after a change or
 * when the filter changes (`exception_filter`: `active` = active and not expired, `all`).
 */
class Settings_InventoryItem_DiscountExceptions_View extends Settings_Vtiger_IndexAjax_View
{
    public const FILTER_ACTIVE = 'active';
    public const FILTER_ALL = 'all';

    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request)
    {
        $qualifiedName = $request->getModule(false);
        $viewer = $this->getViewer($request);
        $viewer->assign('QUALIFIED_MODULE', $qualifiedName);
        self::assignDiscountExceptions($viewer, (string)$request->get('exception_filter'));

        $viewer->view('DiscountExceptions.tpl', $qualifiedName);
    }

    /**
     * Assigns DISCOUNT_EXCEPTION_FILTER and DISCOUNT_EXCEPTIONS (display rows with plain text, the template escapes it, in the priority order of the exceptions:
     * account, group, all customers; item, category, all items; the higher discount first).
     *
     * @param Vtiger_Viewer $viewer
     * @param string        $filter FILTER_ACTIVE (default) or FILTER_ALL
     *
     * @return void
     */
    public static function assignDiscountExceptions(Vtiger_Viewer $viewer, string $filter): void
    {
        $filter = self::FILTER_ALL === $filter ? self::FILTER_ALL : self::FILTER_ACTIVE;
        $exceptions = InventoryItem_Discount_Model::getExceptions();
        $rows = [];

        usort($exceptions, static fn(array $first, array $second) => [
                array_search($first['scope'], InventoryItem_Discount_Model::EXCEPTION_SCOPES, true),
                array_search($first['target'], InventoryItem_Discount_Model::EXCEPTION_TARGETS, true),
                -$first['discount'],
                $first['id'],
            ] <=> [
                array_search($second['scope'], InventoryItem_Discount_Model::EXCEPTION_SCOPES, true),
                array_search($second['target'], InventoryItem_Discount_Model::EXCEPTION_TARGETS, true),
                -$second['discount'],
                $second['id'],
            ]);

        foreach ($exceptions as $exception) {
            $state = InventoryItem_Discount_Model::getExceptionState($exception);

            if (self::FILTER_ACTIVE === $filter && in_array($state, ['expired', 'inactive'], true)) {
                continue;
            }

            $rows[] = [
                'id'            => $exception['id'],
                'active'        => $exception['active'],
                'state'         => $state,
                'scope_label'   => decode_html(self::getScopeLabel($exception)),
                'scope_url'     => 'account' === $exception['scope'] ? self::getDetailUrl('Accounts', (int)$exception['scope_value']) : '',
                'target_label'  => decode_html(self::getTargetLabel($exception)),
                'target_url'    => 'item' === $exception['target'] ? self::getDetailUrl($exception['target_module'], (int)$exception['target_value']) : '',
                'discount'      => InventoryItem_SimplifiedItems_Model::formatPercentForUser($exception['discount']) . ' %',
                'validity'      => self::getValidityLabel($exception),
                'permanent'     => null === $exception['valid_from'] && null === $exception['valid_to'],
                'min_quantity'  => null === $exception['min_quantity'] || 0.0 === $exception['min_quantity'] ? '' : self::formatQuantity($exception['min_quantity']),
                'note'          => decode_html($exception['note']),
            ];
        }

        $viewer->assign('DISCOUNT_EXCEPTION_FILTER', $filter);
        $viewer->assign('DISCOUNT_EXCEPTIONS', $rows);
    }

    /**
     * @param array $exception
     *
     * @return string "Account: <name>", "Group: <value>" or "All customers"
     */
    protected static function getScopeLabel(array $exception): string
    {
        $label = InventoryItem_Discount_Model::getExceptionScopeLabel($exception);

        return match ($exception['scope']) {
            'account' => vtranslate('LBL_DISCOUNT_EXCEPTION_ACCOUNT_PREFIX', 'Settings:InventoryItem', $label),
            'group' => vtranslate('LBL_DISCOUNT_EXCEPTION_GROUP_PREFIX', 'Settings:InventoryItem', $label),
            default => $label,
        };
    }

    /**
     * @param array $exception
     *
     * @return string "Product: <name>", "Service: <name>", "Product category: <value>", "Service category: <value>" or "All items"
     */
    protected static function getTargetLabel(array $exception): string
    {
        $label = InventoryItem_Discount_Model::getExceptionTargetLabel($exception);
        $isProduct = InventoryItem_Discount_Model::SECTION_PRODUCTS === $exception['target_module'];

        return match ($exception['target']) {
            'item' => vtranslate($isProduct ? 'LBL_DISCOUNT_EXCEPTION_PRODUCT_PREFIX' : 'LBL_DISCOUNT_EXCEPTION_SERVICE_PREFIX', 'Settings:InventoryItem', $label),
            'category' => vtranslate($isProduct ? 'LBL_DISCOUNT_EXCEPTION_PRODUCT_CATEGORY_PREFIX' : 'LBL_DISCOUNT_EXCEPTION_SERVICE_CATEGORY_PREFIX', 'Settings:InventoryItem', $label),
            default => $label,
        };
    }

    /**
     * @param array $exception
     *
     * @return string "Permanent", "From <date>", "Until <date>" or "<date> – <date>" (dates in the user's format)
     */
    protected static function getValidityLabel(array $exception): string
    {
        $from = null === $exception['valid_from'] ? '' : DateTimeField::convertToUserFormat($exception['valid_from']);
        $to = null === $exception['valid_to'] ? '' : DateTimeField::convertToUserFormat($exception['valid_to']);

        return match (true) {
            '' === $from && '' === $to => vtranslate('LBL_DISCOUNT_EXCEPTION_PERMANENT', 'Settings:InventoryItem'),
            '' === $to => vtranslate('LBL_DISCOUNT_EXCEPTION_VALID_FROM_DATE', 'Settings:InventoryItem', $from),
            '' === $from => vtranslate('LBL_DISCOUNT_EXCEPTION_VALID_TO_DATE', 'Settings:InventoryItem', $to),
            default => $from . ' – ' . $to,
        };
    }

    /**
     * @param string $module
     * @param int    $recordId
     *
     * @return string
     */
    protected static function getDetailUrl(string $module, int $recordId): string
    {
        return $recordId > 0 ? 'index.php?module=' . $module . '&view=Detail&record=' . $recordId : '';
    }

    /**
     * @param float $quantity
     *
     * @return string the quantity in the user's number format with its own decimals (at most 3, no trailing zeros)
     */
    public static function formatQuantity(float $quantity): string
    {
        $decimals = strlen(rtrim(substr(number_format($quantity, 3, '.', ''), -3), '0'));

        return InventoryItem_SimplifiedItems_Model::formatNumber(number_format($quantity, $decimals, '.', ''), $decimals);
    }
}

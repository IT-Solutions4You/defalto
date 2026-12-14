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
 * Modal to add or edit a discount exception: `id` edits a stored exception; without it the modal adds one, optionally
 * prefilled with `scope` and `scope_value` (the Accounts widget opens it for an account).
 */
class Settings_InventoryItem_DiscountExceptionEdit_View extends Settings_Vtiger_IndexAjax_View
{
    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request)
    {
        $id = (int)$request->get('id');
        $exception = $id ? InventoryItem_Discount_Model::getException($id) : self::getNewException($request);

        if (null === $exception) {
            throw new Exception(vtranslate('LBL_DISCOUNT_EXCEPTION_NOT_FOUND', 'InventoryItem'));
        }

        $matrix = InventoryItem_Discount_Model::getMatrix();
        $groups = self::getPicklistOptions('Accounts', $matrix['account_field'], 'group' === $exception['scope'] ? $exception['scope_value'] : '');
        $categories = [];
        $itemModules = [];

        foreach (InventoryItem_Discount_Model::getSectionFieldKeys() as $section => $fieldKey) {
            $stored = 'category' === $exception['target'] && $section === $exception['target_module'] ? $exception['target_value'] : '';
            $categories[$section] = self::getPicklistOptions($section, $matrix[$fieldKey], $stored);
            $itemModules[$section] = vtranslate($section, $section);
        }

        // Without the account field no group can match, so a new exception does not offer the group scope
        $scopes = array_filter(
            InventoryItem_Discount_Model::EXCEPTION_SCOPES,
            static fn(string $scope) => 'group' !== $scope || !empty($groups),
        );
        $targetModule = '' === $exception['target_module'] ? InventoryItem_Discount_Model::SECTION_PRODUCTS : $exception['target_module'];
        $isAccount = 'account' === $exception['scope'] && '' !== $exception['scope_value'];
        $isItem = 'item' === $exception['target'] && '' !== $exception['target_value'];

        $qualifiedName = $request->getModule(false);
        $viewer = $this->getViewer($request);
        $viewer->assign('QUALIFIED_MODULE', $qualifiedName)
            ->assign('EXCEPTION', $exception)
            ->assign('EXCEPTION_SCOPES', $scopes)
            ->assign('EXCEPTION_TARGETS', InventoryItem_Discount_Model::EXCEPTION_TARGETS)
            ->assign('EXCEPTION_GROUPS', $groups)
            ->assign('EXCEPTION_CATEGORIES', $categories)
            ->assign('EXCEPTION_ITEM_MODULES', $itemModules)
            ->assign('EXCEPTION_TARGET_MODULE', $targetModule)
            ->assign('EXCEPTION_ACCOUNT_ID', $isAccount ? $exception['scope_value'] : '')
            ->assign('EXCEPTION_ACCOUNT_NAME', $isAccount ? decode_html(InventoryItem_Discount_Model::getExceptionScopeLabel($exception)) : '')
            ->assign('EXCEPTION_ITEM_ID', $isItem ? $exception['target_value'] : '')
            ->assign('EXCEPTION_ITEM_NAME', $isItem ? decode_html(InventoryItem_Discount_Model::getExceptionTargetLabel($exception)) : '')
            ->assign('EXCEPTION_NOTE', decode_html($exception['note']))
            ->assign('EXCEPTION_DISCOUNT', $id ? InventoryItem_SimplifiedItems_Model::formatPercentForUser($exception['discount']) : '')
            ->assign('EXCEPTION_VALID_FROM', null === $exception['valid_from'] ? '' : DateTimeField::convertToUserFormat($exception['valid_from']))
            ->assign('EXCEPTION_VALID_TO', null === $exception['valid_to'] ? '' : DateTimeField::convertToUserFormat($exception['valid_to']))
            ->assign('EXCEPTION_MIN_QUANTITY', empty($exception['min_quantity']) ? '' : Settings_InventoryItem_DiscountExceptions_View::formatQuantity($exception['min_quantity']))
            ->assign('USER_DATE_FORMAT', Users_Record_Model::getCurrentUserModel()->get('date_format'));

        $viewer->view('DiscountExceptionEdit.tpl', $qualifiedName);
    }

    /**
     * @param Vtiger_Request $request optional `scope` and `scope_value` to prefill
     *
     * @return array a new exception (shape of InventoryItem_Discount_Model::getException()); an unknown scope or an
     *               account id that is not a number is ignored
     */
    protected static function getNewException(Vtiger_Request $request): array
    {
        $scope = (string)$request->get('scope');
        $scopeValue = trim((string)$request->get('scope_value'));
        $scope = in_array($scope, InventoryItem_Discount_Model::EXCEPTION_SCOPES, true) ? $scope : 'all';

        if ('account' === $scope && !ctype_digit($scopeValue)) {
            $scopeValue = '';
        }

        return [
            'id'            => 0,
            'scope'         => $scope,
            'scope_value'   => 'all' === $scope ? '' : $scopeValue,
            'target'        => 'all',
            'target_module' => '',
            'target_value'  => '',
            'discount'      => 0.0,
            'valid_from'    => null,
            'valid_to'      => null,
            'min_quantity'  => null,
            'note'          => '',
            'active'        => true,
        ];
    }

    /**
     * @param string $module
     * @param string $fieldName picklist field of the matrix ('' = not used)
     * @param string $stored    stored value of the exception, kept as an option when it is no longer a picklist value
     *
     * @return array value => translated label; empty when the matrix does not use the field (and nothing is stored)
     */
    protected static function getPicklistOptions(string $module, string $fieldName, string $stored): array
    {
        $fieldModel = '' === $fieldName ? null : (InventoryItem_Discount_Model::getPicklistFields($module)[$fieldName] ?? null);
        $options = [];

        foreach ((array)($fieldModel?->getPicklistValues() ?? []) as $value => $label) {
            $options[(string)$value] = $label;
        }

        if ('' !== $stored && !isset($options[$stored])) {
            $options[$stored] = vtranslate($stored, $module);
        }

        return $options;
    }
}

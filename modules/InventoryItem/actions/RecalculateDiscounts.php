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
 * Recalculates the automatic discounts of the items of a document (after its account changed or with the Recalculate
 * button); items with a manual discount are kept. Request: `record` (document), optional `account_id` (account of the
 * edit view; without it the stored account of the document), optional `mode=preview` (dry run for the confirmation,
 * nothing is saved) and, for the preview only, optional `status` (status selected in the edit view; without it the stored
 * status). The save is refused for a document in a locked state; the preview reports it with `locked`.
 * Result: InventoryItem_Discount_Model::recalculateItems() plus `mode`, `locked` and `message`.
 */
class InventoryItem_RecalculateDiscounts_Action extends Core_Controller_Action
{
    public const MODE_PREVIEW = 'preview';

    /**
     * @inheritDoc
     */
    public function requiresPermission(Vtiger_Request $request): array
    {
        $permissions = parent::requiresPermission($request);
        $permissions[] = ['module_parameter' => 'module', 'action' => 'EditView'];

        return $permissions;
    }

    /**
     * @inheritDoc
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        parent::checkPermission($request);

        $parentId = (int)$request->get('record');

        if (!$parentId || !InventoryItem_Utils_Helper::isInventoryModule((string)getSalesEntityType($parentId))) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        InventoryItem_ParentEntity_Model::requireEditableParent($parentId);

        return true;
    }

    /**
     * The preview only reads; the recalculation writes and needs a POST with the CSRF token.
     *
     * @inheritDoc
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        if ($this->isPreview($request)) {
            return $request->validateReadAccess();
        }

        return $request->validateWriteAccess();
    }

    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request)
    {
        $parentId = (int)$request->get('record');
        $preview = $this->isPreview($request);
        $accountId = InventoryItem_Discount_Model::getAccountIdForRequest($request, $parentId);

        if ($accountId && !Users_Privileges_Model::isPermitted('Accounts', 'DetailView', $accountId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        if (!$preview) {
            InventoryItem_Discount_Model::requireUnlockedParent($parentId);
        }

        $locked = $preview && InventoryItem_Discount_Model::isParentLockedForRequest($request, $parentId);
        $result = InventoryItem_Discount_Model::recalculateItems($parentId, $accountId, !$preview, InventoryItem_Discount_Model::getDocumentDate($parentId, $request));
        $result['mode'] = $preview ? self::MODE_PREVIEW : 'save';
        $result['locked'] = $locked;

        if ($locked) {
            $result['message'] = vtranslate('LBL_AUTO_DISCOUNTS_LOCKED', 'InventoryItem');
        } elseif (!$result['updated']) {
            $result['message'] = vtranslate('LBL_AUTO_DISCOUNTS_UP_TO_DATE', 'InventoryItem');
        } else {
            $result['message'] = vtranslate($preview ? 'LBL_AUTO_DISCOUNTS_PREVIEW' : 'LBL_AUTO_DISCOUNTS_RECALCULATED', 'InventoryItem', $result['updated'], $result['skipped_manual']);
        }

        $response = new Vtiger_Response();
        $response->setResult($result);
        $response->emit();
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return bool
     */
    protected function isPreview(Vtiger_Request $request): bool
    {
        return self::MODE_PREVIEW === $request->get('mode');
    }
}

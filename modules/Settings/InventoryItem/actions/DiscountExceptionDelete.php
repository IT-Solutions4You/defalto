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
 * Deletes the discount exception `id` (the Discounts tab asks for a confirmation first). Result `true`.
 */
class Settings_InventoryItem_DiscountExceptionDelete_Action extends Settings_Vtiger_Index_Action
{
    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request): void
    {
        $id = (int)$request->get('id');

        if (null === InventoryItem_Discount_Model::getException($id)) {
            throw new Exception(vtranslate('LBL_DISCOUNT_EXCEPTION_NOT_FOUND', 'InventoryItem'));
        }

        InventoryItem_Discount_Model::deleteException($id);

        $response = new Vtiger_Response();
        $response->setResult(true);
        $response->emit();
    }

    /**
     * @inheritDoc
     */
    public function validateRequest(Vtiger_Request $request): bool
    {
        return $request->validateWriteAccess();
    }
}

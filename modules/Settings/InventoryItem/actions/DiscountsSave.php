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
 * Saves the Discounts tab: `modules` (JSON list of parent modules), `matrix` (JSON, shape of InventoryItem_Discount_Model::getMatrix())
 * and optional `locked_states` (JSON {module: [status values]}, statuses in which the automatic discounts are not recalculated).
 * The locked states and the matrix are validated before anything is saved, so invalid values change nothing.
 */
class Settings_InventoryItem_DiscountsSave_Action extends Settings_Vtiger_Index_Action
{
    /**
     * @inheritDoc
     */
    public function process(Vtiger_Request $request): void
    {
        $modules = $request->get('modules');
        $matrix = $request->get('matrix');
        $lockedStates = $request->has('locked_states') ? $request->get('locked_states') : null;

        if (!is_array($modules) || !is_array($matrix) || (null !== $lockedStates && !is_array($lockedStates))) {
            throw new Exception(vtranslate('LBL_DISCOUNT_INVALID_REQUEST', $request->getModule(false)));
        }

        // Validated first: invalid locked states change nothing
        if (null !== $lockedStates) {
            InventoryItem_Discount_Model::getNormalizedLockedStates($lockedStates);
        }

        InventoryItem_Discount_Model::saveMatrix($matrix);

        if (null !== $lockedStates) {
            InventoryItem_Discount_Model::saveLockedStates($lockedStates);
        }

        InventoryItem_Discount_Model::saveEnabledModules($modules);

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

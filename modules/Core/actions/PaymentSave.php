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
 * Save of the full payment form: checks the amounts entered per document (payment_allocation[document id]) and
 * passes them to Core_PaymentAllocation_Model before the record is saved; amounts above the payment amount stop the
 * save. Each payment module extends it as <Module>_Save_Action.
 */
abstract class Core_PaymentSave_Action extends Vtiger_Save_Action
{
    /**
     * Checks and keeps the entered split for the save and saves the payment.
     *
     * @param Vtiger_Request $request
     * @return Vtiger_Record_Model
     * @throws Exception when the entered amounts exceed the payment amount
     */
    public function saveRecord($request)
    {
        $allocation = $request->get('payment_allocation');

        if (is_array($allocation) && $allocation) {
            $moduleName = $request->getModule();
            $amounts = $this->getAllocationAmounts($allocation);
            Core_PaymentAllocation_Model::getInstance(Core_PaymentConfig_Helper::getInstance($moduleName))->validateRequestedSplit(
                $amounts,
                Core_Multireference_UIType::getRecordIds($request->get(Core_PaymentConfig_Helper::FIELD_RELATION)),
                (float)CurrencyField::convertToDBFormat((string)$request->get(Core_PaymentConfig_Helper::FIELD_AMOUNT), null, true),
                (int)$request->get(Core_PaymentConfig_Helper::FIELD_AMOUNT_CURRENCY)
            );
            Core_PaymentAllocation_Model::setRequestedAmounts($moduleName, $amounts);
        }

        return parent::saveRecord($request);
    }

    /**
     * Converts the entered amounts from the user format: [document id => amount].
     *
     * @param array $allocation Submitted amounts per document id
     * @return array<int, float>
     */
    protected function getAllocationAmounts(array $allocation): array
    {
        $amounts = [];

        foreach ($allocation as $documentId => $value) {
            if ((int)$documentId > 0 && trim((string)$value) !== '') {
                $amounts[(int)$documentId] = (float)CurrencyField::convertToDBFormat((string)$value, null, true);
            }
        }

        return $amounts;
    }
}

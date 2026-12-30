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
 * save. Documents of switched-off integrations the payment is linked to are kept. Each payment module extends it as
 * <Module>_Save_Action.
 */
abstract class Core_PaymentSave_Action extends Vtiger_Save_Action
{
    /**
     * Linked documents of the edited payment that the form does not show (switched-off integrations).
     *
     * @var int[]
     */
    protected array $hiddenDocumentIds = [];

    /**
     * Checks and keeps the entered split for the save and saves the payment.
     *
     * @param Vtiger_Request $request
     * @return Vtiger_Record_Model
     * @throws Exception when the entered amounts exceed the payment amount
     */
    public function saveRecord($request)
    {
        $moduleName = $request->getModule();
        $recordId = (int)$request->get('record');
        $this->hiddenDocumentIds = $recordId > 0 && $request->has(Core_PaymentConfig_Helper::FIELD_RELATION)
            ? Core_PaymentValues_Helper::getHiddenDocumentIds(Vtiger_Record_Model::getInstanceById($recordId, $moduleName))
            : [];
        $allocation = $request->get('payment_allocation');

        if (is_array($allocation) && $allocation) {
            $config = Core_PaymentConfig_Helper::getInstance($moduleName);
            $documentIds = $this->getSubmittedDocumentIds($request);
            $amount = (float)CurrencyField::convertToDBFormat((string)$request->get(Core_PaymentConfig_Helper::FIELD_AMOUNT), null, true);
            $currencyId = (int)$request->get(Core_PaymentConfig_Helper::FIELD_AMOUNT_CURRENCY);
            $amounts = $this->getAllocationAmounts($allocation);

            if ($this->hiddenDocumentIds) {
                $amounts = $this->addHiddenAmounts($config, $recordId, $amounts, $documentIds, $amount);
            }

            Core_PaymentAllocation_Model::getInstance($config)->validateRequestedSplit($amounts, $documentIds, $amount, $currencyId);
            Core_PaymentAllocation_Model::setRequestedAmounts($moduleName, $amounts);
        }

        return parent::saveRecord($request);
    }

    /**
     * Returns the documents of the form together with the hidden linked documents.
     *
     * @param Vtiger_Request $request
     * @return int[]
     */
    protected function getSubmittedDocumentIds(Vtiger_Request $request): array
    {
        $documentIds = Core_Multireference_UIType::getRecordIds($request->get(Core_PaymentConfig_Helper::FIELD_RELATION));

        return array_values(array_unique(array_merge($documentIds, $this->hiddenDocumentIds)));
    }

    /**
     * Keeps the stored amounts of the hidden documents in the entered split. A part left over goes to the last
     * document of the form by due date, so the hidden documents keep exactly their amounts.
     *
     * @param Core_PaymentConfig_Helper $config      Payment module configuration
     * @param int                       $recordId    Edited payment record id
     * @param array<int, float>         $amounts     Entered amounts [document id => amount]
     * @param int[]                     $documentIds Documents of the form and the hidden documents
     * @param float                     $amount      Payment amount
     * @return array<int, float>
     * @throws Exception
     */
    protected function addHiddenAmounts(Core_PaymentConfig_Helper $config, int $recordId, array $amounts, array $documentIds, float $amount): array
    {
        $stored = $config->getAssociatedModel()->fetchAmounts($recordId);

        foreach ($this->hiddenDocumentIds as $documentId) {
            $amounts[$documentId] = (float)($stored[$documentId] ?? 0.0);
        }

        $visibleIds = array_values(array_diff($documentIds, $this->hiddenDocumentIds));
        $leftOver = $amount - array_sum(array_map(static fn($value) => max(0.0, (float)$value), $amounts));

        if ($visibleIds && $leftOver > Core_PaymentCalculation_Helper::EPSILON) {
            $documents = Core_PaymentAllocation_Model::getInstance($config)->getOrderedDocuments($visibleIds);
            $lastId = (int)end($documents)->getId();
            $amounts[$lastId] = max(0.0, (float)($amounts[$lastId] ?? 0.0)) + $leftOver;
        }

        return $amounts;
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

    /**
     * Builds the record from the form and keeps the hidden linked documents (switched-off integrations). The form
     * neither shows nor submits them, because the reference field no longer lists their modules, so a plain edit
     * would otherwise drop them and their payments would stop counting.
     *
     * @param Vtiger_Request $request
     * @return Vtiger_Record_Model
     * @throws Exception
     */
    protected function getRecordModelFromRequest(Vtiger_Request $request)
    {
        $recordModel = parent::getRecordModelFromRequest($request);

        if ($this->hiddenDocumentIds) {
            $fieldName = Core_PaymentConfig_Helper::FIELD_RELATION;
            $documentIds = Core_Multireference_UIType::getRecordIds($recordModel->get($fieldName));
            $recordModel->set($fieldName, Core_Multireference_UIType::convertToValue(array_values(array_unique(array_merge($documentIds, $this->hiddenDocumentIds)))));
        }

        return $recordModel;
    }
}

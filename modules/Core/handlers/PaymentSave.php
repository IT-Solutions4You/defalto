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
 * Before-save hook of a payment. It refuses an amount that is not greater than zero (a refund is a positive payment
 * of the other payment module), also for imports, workflows and web services that skip the form validation. A lowered
 * amount of a saved payment that brings no entered split may not fall below its stored split
 * (Core_PaymentAllocation_Model::validateStoredSplit()), so a change in the detail never moves amounts between documents.
 * A payment may reference any number of documents; this is the place for edition checks (for example a limit of
 * documents per payment) once the payment modules are split into a free and a paid edition. The read-only values,
 * the split of the amount over the documents and the document synchronisation are handled by the payment entity
 * (Core_PaymentEntity_Model::save_module()).
 */
abstract class Core_PaymentSave_Handler extends VTEventHandler
{
    /**
     * Returns the configuration of the payment module this class belongs to.
     *
     * @return Core_PaymentConfig_Helper
     * @throws Exception
     */
    protected function getConfig(): Core_PaymentConfig_Helper
    {
        return Core_PaymentConfig_Helper::getForClass(static::class);
    }

    /**
     * Handles the before-save event of a payment: refuses an amount that is not positive, and an amount below the
     * stored split when the save brings no entered amounts and keeps the documents.
     *
     * @param string       $handlerType Event name
     * @param VTEntityData $entityData  Payment entity data
     * @return void
     * @throws Exception
     */
    public function handleEvent($handlerType, $entityData)
    {
        if ($entityData->getModuleName() !== $this->getConfig()::MODULE || $handlerType !== Core_PaymentConfig_Helper::EVENT_BEFORE_SAVE) {
            return;
        }

        $amount = Core_PaymentCalculation_Helper::parseAmount($entityData->get(Core_PaymentConfig_Helper::FIELD_AMOUNT));

        if ($amount <= Core_PaymentCalculation_Helper::EPSILON) {
            throw new Exception(vtranslate('LBL_AMOUNT_GREATER_THAN_ZERO', $this->getConfig()::MODULE));
        }

        // a save without entered amounts (detail, import, workflow) keeps the stored split, so it may not exceed the amount
        if (!$entityData->isNew() && !Core_PaymentAllocation_Model::hasRequestedAmounts($this->getConfig()::MODULE)) {
            $this->validateStoredSplit($entityData, $amount);
        }
    }

    /**
     * Checks a lowered amount of a saved payment against its stored split.
     *
     * @param VTEntityData $entityData Payment entity data
     * @param float        $amount     Payment amount after the save
     * @return void
     * @throws Exception when the stored split exceeds the lowered amount
     */
    protected function validateStoredSplit(VTEntityData $entityData, float $amount): void
    {
        $paymentId = (int)$entityData->getId();
        $relation = $entityData->get(Core_PaymentConfig_Helper::FIELD_RELATION);
        $documentIds = array_values(array_filter(Core_Multireference_UIType::getRecordIds($relation), 'isRecordExists'));
        $oldAmount = Core_PaymentCalculation_Helper::parseAmount(
            Vtiger_Record_Model::getInstanceById($paymentId, $this->getConfig()::MODULE)->get(Core_PaymentConfig_Helper::FIELD_AMOUNT)
        );
        $currencyId = (int)$entityData->get(Core_PaymentConfig_Helper::FIELD_AMOUNT_CURRENCY);

        Core_PaymentAllocation_Model::getInstance($this->getConfig())->validateStoredSplit($paymentId, $documentIds, $amount, $oldAmount, $currencyId);
    }
}

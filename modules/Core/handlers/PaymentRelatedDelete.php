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
 * Removes a deleted integrated document from its payments. Restoring the document does not link it again,
 * it only recalculates the paid amount, balance and status of the document from the payments still linked to it.
 */
abstract class Core_PaymentRelatedDelete_Handler extends VTEventHandler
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
     * Handles the after-delete and after-restore events of an integrated document module.
     *
     * @param string       $handlerType Event name
     * @param VTEntityData $entityData  Document entity data
     * @return void
     * @throws Exception
     */
    public function handleEvent($handlerType, $entityData)
    {
        $moduleName = (string)$entityData->getModuleName();
        $events = [Core_PaymentConfig_Helper::EVENT_AFTER_DELETE, Core_PaymentConfig_Helper::EVENT_AFTER_RESTORE];

        // The events manager calls every active handler for the event, so documents are filtered here
        // before the integration configuration is loaded.
        if (!in_array($handlerType, $events, true) || !Core_PaymentConfig_Helper::isDocumentModule($moduleName)) {
            return;
        }

        // A switched-off sales order or proforma still passes its linked payments on to its invoices
        if (!$this->getConfig()->getIntegrationModel()->isActive($moduleName)
            && !Core_PaymentSourceDocument_Model::isSwitchedOffSource($moduleName, $this->getConfig()::MODULE)) {
            return;
        }

        $documentSync = $this->getConfig()->getDocumentSyncModel();
        $recordId = (int)$entityData->getId();

        if ($handlerType === Core_PaymentConfig_Helper::EVENT_AFTER_RESTORE) {
            // The delete removed the links, so the stored paid amount of the restored document is stale.
            $documentSync->recalculateDocument($moduleName, $recordId);
        } else {
            $documentSync->handleDocumentDelete($recordId);
        }

        // The payments of a sales order are split again over its remaining invoices; a deleted or restored
        // sales order removes or brings back its payments on its invoices
        $sourceDocument = Core_PaymentSourceDocument_Model::getInstance();
        $sourceDocument->recalculateSiblings($moduleName, $recordId);

        if (Core_PaymentSourceDocument_Model::isSourceModule($moduleName)) {
            $sourceDocument->recalculateTargets($moduleName, $recordId);
        }
    }
}

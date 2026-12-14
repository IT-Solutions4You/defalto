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
 * Queues documents for the approval process when they, their items or their requests are saved or deleted, and refuses
 * every save of a request that does not come from the process (webservice, import). A new document or a copy starts in
 * the initial status of the rule. The handler receives the events of every module, so it filters the modules itself.
 */
class Approvals_Process_Handler extends VTEventHandler
{
    /**
     * @param string       $name
     * @param VTEntityData $data
     *
     * @return void
     * @throws Exception when a request is saved outside the approval process
     */
    public function handleEvent($name, $data)
    {
        if (Approvals_Process_Model::isProcessing() || !is_object($data) || !method_exists($data, 'getModuleName')) {
            return;
        }

        $moduleName = (string)$data->getModuleName();

        if ('vtiger.entity.beforesave' === $name) {
            if ('Approvals' === $moduleName) {
                throw new Exception(vtranslate('LBL_APPROVAL_NOT_EDITABLE', 'Approvals'));
            }

            if ($data->isNew() && in_array($moduleName, Approvals_Install_Model::SUPPORTED_MODULES, true)) {
                $this->setInitialStatus($data, $moduleName);
            }

            return;
        }

        if ('InventoryItem' === $moduleName) {
            $recordId = (int)$data->get('parentid');
        } elseif ('Approvals' === $moduleName) {
            // A deleted request: the record is checked again
            $recordId = 'vtiger.entity.afterdelete' === $name ? (int)$data->get('related_to') : 0;
        } elseif (in_array($moduleName, Approvals_Install_Model::SUPPORTED_MODULES, true) && 'vtiger.entity.aftersave' === $name) {
            $recordId = (int)$data->getId();
        } else {
            return;
        }

        if ($recordId && Approvals_Rule_Model::getActiveInstance((string)getSalesEntityType($recordId))) {
            Approvals_Process_Model::queue($recordId);
        }
    }

    /**
     * A new document or a copy starts in the initial status of the rule, whatever status was submitted, so an approval
     * or a status reached by the original document is never taken over.
     *
     * @param VTEntityData $data
     * @param string       $moduleName
     *
     * @return void
     * @throws Exception
     */
    protected function setInitialStatus(VTEntityData $data, string $moduleName): void
    {
        $rule = Approvals_Rule_Model::getActiveInstance($moduleName);

        if (!$rule || '' === $rule->getInitialValue() || !$rule->getStatusField() || !$rule->appliesToNewRecords()) {
            return;
        }

        $statusField = $rule->getStatusField();

        if (trim(decode_html((string)($data->getData()[$statusField] ?? ''))) !== $rule->getInitialValue()) {
            $data->set($statusField, $rule->getInitialValue());
        }
    }
}

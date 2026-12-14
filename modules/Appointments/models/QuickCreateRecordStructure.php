<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_QuickCreateRecordStructure_Model extends Vtiger_QuickCreateRecordStructure_Model
{
    /**
     * @return array
     */
    public function getStructure(): array
    {
        $structure = parent::getStructure();
        $recordModel = $this->getRecord();
        $moduleModel = $this->getModule();

        if (!$recordModel->getId() && $moduleModel->isCreateAttachmentsEnabled()) {
            $structure[Appointments_Module_Model::ATTACHMENTS_FIELD] = $moduleModel->getAttachmentsField();
        }

        if (!$recordModel->isAllDayEvent()) {
            return $structure;
        }

        foreach ($structure as $fieldModel) {
            if ('datetime' === $fieldModel->getFieldDataType()) {
                $fieldName = $fieldModel->getName();
                $fieldModel->set('is_all_day', true);

                if ($recordModel->getId()) {
                    $fieldModel->set('all_day_date', $recordModel->getAllDayDate($fieldName));
                }
            }
        }

        return $structure;
    }
}

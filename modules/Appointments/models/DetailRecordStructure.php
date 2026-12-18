<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_DetailRecordStructure_Model extends Vtiger_DetailRecordStructure_Model
{
    /**
     * @return array
     */
    public function getStructure(): array
    {
        $structure = parent::getStructure();
        $recordModel = $this->getRecord();

        // No record exists when the structure is built for a custom view (list filter) editor.
        if (!$recordModel instanceof Appointments_Record_Model || !$recordModel->isAllDayEvent()) {
            return $structure;
        }

        foreach ($structure as $fields) {
            foreach ($fields as $fieldModel) {
                if ('datetime' === $fieldModel->getFieldDataType()) {
                    $fieldName = $fieldModel->getName();
                    $fieldModel
                        ->set('is_all_day', true)
                        ->set('all_day_date', $recordModel->getAllDayDate($fieldName));
                }
            }
        }

        return $structure;
    }
}

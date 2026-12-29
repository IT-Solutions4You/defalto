<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class DiscountExceptions_Save_Action extends Vtiger_Save_Action
{
    /**
     * Saves the record; a duplicated record also gets a copy of the definition of its source.
     *
     * @param Vtiger_Request $request
     *
     * @return Vtiger_Record_Model
     * @throws Exception
     */
    public function saveRecord($request)
    {
        $sourceId = (int)$request->get('record') ? 0 : (int)$request->get('duplicateFrom');
        $recordModel = parent::saveRecord($request);

        if ($sourceId && 'DiscountExceptions' === getSalesEntityType($sourceId) && Users_Privileges_Model::isPermitted('DiscountExceptions', 'DetailView', $sourceId)) {
            DiscountExceptions_Item_Model::getInstance()->copyRows($sourceId, (int)$recordModel->getId());
        }

        return $recordModel;
    }
}

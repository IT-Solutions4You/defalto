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
 * Approval request record; decided through the buttons on the approved record, never edited by hand.
 */
class Approvals_Record_Model extends Vtiger_Record_Model
{
    /**
     * Requests are not editable; the decision is made on the approved record.
     *
     * @return bool
     */
    public function isEditable()
    {
        return false;
    }

    /**
     * Only administrators may delete a request (the approved record is then checked again).
     *
     * @return bool
     */
    public function isDeletable()
    {
        return Users_Record_Model::getCurrentUserModel()->isAdminUser() && parent::isDeletable();
    }
}

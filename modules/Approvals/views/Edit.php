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
 * Approval requests cannot be created or edited by hand.
 */
class Approvals_Edit_View extends Vtiger_Edit_View
{
    /**
     * @inheritDoc
     */
    public function checkPermission(Vtiger_Request $request): bool
    {
        throw new Exception(vtranslate('LBL_APPROVAL_NOT_EDITABLE', 'Approvals'));
    }
}

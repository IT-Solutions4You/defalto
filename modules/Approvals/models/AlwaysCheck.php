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
 * Every record in a status that needs an approval is approved by an approver.
 */
class Approvals_AlwaysCheck_Model extends Approvals_Check_Model
{
    /**
     * @inheritDoc
     */
    public function evaluate(Vtiger_Record_Model $recordModel, int $requesterId = 0): array
    {
        return [
            'required' => true,
            'reason' => vtranslate('LBL_REASON_ALWAYS', 'Approvals'),
            'rows' => [],
        ];
    }
}

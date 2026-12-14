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
 * List of approval requests: no add button and no mass edit or merge; only administrators delete requests.
 */
class Approvals_ListView_Model extends Vtiger_ListView_Model
{
    /**
     * @inheritDoc
     */
    public function getBasicLinks()
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getListViewMassActions($linkParams)
    {
        $links = parent::getListViewMassActions($linkParams);
        $hiddenLabels = ['LBL_EDIT', 'LBL_MERGE_SELECTED_RECORDS'];

        if (!Users_Record_Model::getCurrentUserModel()->isAdminUser()) {
            $hiddenLabels[] = 'LBL_DELETE';
        }

        foreach ($links as $linkType => $typeLinks) {
            $links[$linkType] = array_values(array_filter(
                (array)$typeLinks,
                static fn($link) => !in_array($link->getLabel(), $hiddenLabels, true)
            ));
        }

        return $links;
    }
}

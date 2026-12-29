<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class DiscountExceptions_DetailView_Model extends Vtiger_DetailView_Model
{
    /**
     * Adds the tab with the definition of the discounts (DETAILVIEWTAB link of the module).
     *
     * @return array list of link parameters
     */
    public function getDetailViewRelatedLinks()
    {
        $relatedLinks = parent::getDetailViewRelatedLinks();
        $registeredLinks = Vtiger_Link_Model::getAllByType($this->getModule()->getId(), ['DETAILVIEWTAB'], [
            'MODULE' => $this->getModuleName(),
            'RECORD' => $this->getRecord()->getId(),
        ]);

        foreach ($registeredLinks['DETAILVIEWTAB'] ?? [] as $link) {
            $relatedLinks[] = get_object_vars($link);
        }

        return $relatedLinks;
    }
}

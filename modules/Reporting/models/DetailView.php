<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Reporting_DetailView_Model extends Vtiger_DetailView_Model
{
    public array $skipDetailLinkByLabel = ['LBL_ADD_TAG', 'LBL_KEY_FIELDS'];

    public function getDetailViewLinks($linkParams)
    {
        $recordModel = $this->getRecord();
        $links = [];

        if (Users_Record_Model::getCurrentUserModel()->isAdminUser()) {
            $links[] = [
                'linktype' => self::LINK_MORE,
                'linklabel' => vtranslate('LBL_DELIVERY_HISTORY', 'Settings:Reporting'),
                'linkicon' => '<i class="fa-solid fa-clock-rotate-left"></i>',
                'linkurl' => sprintf('javascript:Reporting_Detail_Js.showDistributionHistory("index.php?module=Reporting&view=DistributionHistory&record=%d");', (int)$linkParams['RECORD']),
            ];
        }

        $links = array_merge($links, [
            [
                'linktype'  => 'DETAILVIEWBASIC',
                'linklabel' => 'Export XLS',
                'linkicon'  => '<i class="fa-solid fa-file-excel"></i>',
                'linkurl'   => sprintf('index.php?module=Reporting&view=Detail&mode=getReportXLS&record=%d', $linkParams['RECORD']),
            ],
            [
                'linktype'  => 'DETAILVIEWBASIC',
                'linklabel' => 'Export PDF',
                'linkicon'  => '<i class="fa-solid fa-file-pdf"></i>',
                'linkurl'   => sprintf('index.php?module=Reporting&view=Detail&mode=getReportPDF&record=%d', $linkParams['RECORD']),
            ],
            $this->getTagsLinkInfo(),
        ]);

        return Vtiger_Link_Model::merge(parent::getDetailViewLinks($linkParams), Vtiger_Link_Model::checkAndConvertLinks($links));
    }

    public function getDetailViewRelatedLinks()
    {
        $relatedLinks = parent::getDetailViewRelatedLinks();
        $recordModel = $this->getRecord();

        if ($recordModel->isSummaryReport()) {
            $relatedLinks[] = [
                'linktype' => 'DETAILVIEWTAB',
                'linklabel' => 'LBL_CHART',
                'linkurl' => $recordModel->getDetailViewUrl() . '&mode=showChart',
                'linkicon' => '<i class="fa-solid fa-chart-column"></i>',
            ];
        }

        return $relatedLinks;
    }
}

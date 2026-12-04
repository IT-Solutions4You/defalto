<?php
/**********************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *********************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * ListView Model Class for Project module
 */
class Project_ListView_Model extends Vtiger_ListView_Model
{
    public function getViewId(object $pagingModel): int
    {
        if ($this->get('stable_schedule_paging')) {
            return (int)$pagingModel->get('viewid');
        }

        return parent::getViewId($pagingModel);
    }

    public function retrieveOrderBy($viewId = 0)
    {
        parent::retrieveOrderBy($viewId);

        if ($this->get('stable_schedule_paging')) {
            $query = $this->getQueryGenerator();
            // Equal creation times must not move projects between schedule pages on refresh.
            $query->setOrderByColumns($query->getOrderByColumns() + ['vtiger_project.projectid' => 'DESC']);
        }
    }

    /**
     * Function to get the list of listview links
     *
     * @param <Array> $linkParams Parameters to be replaced in the link template
     *
     * @return <Array> - an array of Vtiger_Link_Model instances
     */
    public function getListViewLinks($linkParams)
    {
        $links = parent::getListViewLinks($linkParams);

        foreach ($links['LISTVIEWBASIC'] ?? [] as $link) {
            $view = ['LBL_GANTT_VIEW' => 'Gantt', 'LBL_ORGANIZATION_SCHEDULE' => 'Schedule'][$link->getLabel()] ?? '';

            if ($view) {
                $link->set('linkurl', $this->getModule()->getViewSwitchUrl($view));
            }
        }

        $quickLinks = Vtiger_Link_Model::getAllByType($this->getModule()->getId(), ['LISTVIEWQUICK'], $linkParams);

        return Vtiger_Link_Model::merge($links, $quickLinks);
    }
}

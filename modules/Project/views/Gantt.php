<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 * Licensed under the GNU AGPL v3 License. See LICENSE-AGPLv3.txt.
 */

class Project_Gantt_View extends Vtiger_Index_View
{
    public function preProcess(Vtiger_Request $request, bool $display = true): void
    {
        parent::preProcess($request, false);
        $model = new Project_Gantt_Model();
        $listId = $model->getListId((int)$request->get('viewname'));
        $viewer = $this->getViewer($request);
        $viewer->assign('MODULE_BREADCRUMB_TEMPLATE', 'partials/GanttLists.tpl')
            ->assign('MODULE_BREADCRUMB_LABEL', vtranslate('Project', 'Project'))
            ->assign('GANTT_LISTS', $model->getLists())
            ->assign('GANTT_LIST_ID', $listId)
            ->assign('GANTT_LIST_LABEL', CustomView_Record_Model::getInstanceById($listId)->getDisplayName());

        if ($display) {
            $this->preProcessDisplay($request);
        }
    }

    public function process(Vtiger_Request $request)
    {
        $model = new Project_Gantt_Model();
        $listId = $model->getListId((int)$request->get('viewname'));
        $page = $model->getPage($listId, (int)$request->get('page'));
        $paging = new Vtiger_Paging_Model();
        $paging->set('page', $page['page']);
        $paging->set('range', ['start' => $page['range_start'], 'end' => $page['range_end']]);
        $paging->set('prevPageExists', $page['has_previous']);
        $paging->set('nextPageExists', $page['has_next']);
        $user = Users_Record_Model::getCurrentUserModel();
        $template = $request->getMode() === 'contents' ? 'GanttContents.tpl' : 'Gantt.tpl';
        $viewer = $this->getViewer($request);
        $viewer->assign('MODULE', 'Project')
            ->assign('MODULE_NAME', 'Project')
            ->assign('moduleName', 'Project')
            ->assign('QUALIFIED_MODULE', 'Project')
            ->assign('PAGING_MODEL', $paging)
            ->assign('RECORD_COUNT', $page['project_count'])
            ->assign('PAGE_NUMBER', $page['page'])
            ->assign('PAGE_COUNT', $page['page_count'])
            ->assign('GANTT_LIST_ID', $listId)
            ->assign('GANTT_PAGE', $page)
            ->assign('GANTT_ASSIGNEES', $page['data'] ? $model->getAssigneeOptions() : [])
            ->assign('GANTT_JSON', json_encode($page, JSON_THROW_ON_ERROR))
            ->assign('GANTT_LOCALE', $user->get('language'))
            ->assign('GANTT_DATE_FORMAT', $user->get('date_format'))
            ->assign('GANTT_START_MONDAY', $user->get('dayoftheweek') !== 'Sunday');
        $viewer->view($template, 'Project');
    }

    public function getHeaderScripts(Vtiger_Request $request): array
    {
        return array_merge(parent::getHeaderScripts($request), $this->checkAndConvertJsScripts([
            '~/vendor/dhtmlx/gantt/codebase/dhtmlxgantt.js',
            'modules.Project.resources.Chart',
            'modules.Project.resources.Gantt',
        ]));
    }

    public function getHeaderCss(Vtiger_Request $request): array
    {
        return array_merge(parent::getHeaderCss($request), $this->checkAndConvertCssStyles([
            '~/vendor/dhtmlx/gantt/codebase/dhtmlxgantt.css',
            '~/layouts/d1/modules/Project/resources/Chart.css',
            '~/layouts/d1/modules/Project/resources/Gantt.css',
        ]));
    }
}

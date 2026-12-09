<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
class Project_Schedule_View extends Vtiger_Index_View
{
    public static function getInstance(): self
    {
        return new self();
    }

    public function preProcess(Vtiger_Request $request, bool $display = true): void
    {
        parent::preProcess($request, false);

        if (!(int)$request->get('projectid')) {
            $model = new Project_Gantt_Model();
            $listId = $model->getListId((int)$request->get('viewname'));
            $viewer = $this->getViewer($request);
            $viewer->assign('MODULE_BREADCRUMB_TEMPLATE', 'partials/GanttLists.tpl')
                ->assign('MODULE_BREADCRUMB_LABEL', vtranslate('Project', 'Project'))
                ->assign('GANTT_LISTS', $model->getLists())
                ->assign('GANTT_LIST_ID', $listId)
                ->assign('GANTT_LIST_LABEL', CustomView_Record_Model::getInstanceById($listId)->getDisplayName());
        }

        if ($display) {
            $this->preProcessDisplay($request);
        }
    }

    public function process(Vtiger_Request $request)
    {
        echo $this->showContents($request, (int)$request->get('projectid'));
    }

    public function showContents(Vtiger_Request $request, int $projectId, bool $embedded = false): string
    {
        $model = new Project_Schedule_Model();

        if ($projectId) {
            $model->validateProject($projectId);
        }

        $labels = [];

        foreach (['LBL_SCHEDULE', 'LBL_WORKERS', 'LBL_EMPTY', 'LBL_ERROR', 'LBL_PROJECT',
            'LBL_TODAY', 'LBL_MONTH', 'LBL_PREVIOUS', 'LBL_NEXT', 'LBL_ALL', 'LBL_REFRESH',
            'LBL_LEGEND_OVERFLOW'] as $key) {
            $labels[$key] = vtranslate($key, 'Project:Schedule');
        }

        $labels['LBL_PROJECT'] = vtranslate('SINGLE_Project', 'Project');
        $labels['LBL_TASK'] = vtranslate('SINGLE_ProjectTask', 'ProjectTask');
        $labels['LBL_APPLY'] = vtranslate('LBL_APPLY', 'Core');
        $assignees = $model->getAssigneeOptions();
        $user = Users_Record_Model::getCurrentUserModel();
        $month = substr($model->getToday(), 0, 7) . '-01';
        $scope = $model->getPageData($month, $model->getCalendarDate($month)->modify('+1 month')->format('Y-m-d'),
            $projectId, (int)$request->get('viewname'), (int)$request->get('page'));
        $labels['LBL_PROJECT_START'] = vtranslate('Start Date', 'Project');
        $labels['LBL_PROJECT_END'] = vtranslate('Target End Date', 'Project');
        $data = ['today' => $model->getToday(), 'timezone' => $model->getTimeZone()->getName(),
            'locale' => str_replace('_', '-', $user->get('language') ?: 'en_us'),
            'employees' => $scope['employees'], 'projects' => $scope['projects'], 'range' => $scope['range'],
            'events' => $scope['events'], 'listid' => $scope['listid'],
            'page' => $scope['page'], 'page_count' => $scope['page_count'],
            'projectid' => $projectId, 'labels' => $labels, 'embedded' => $embedded];
        $viewer = $this->getViewer($request);
        $viewer->assign('MODULE', 'Project')
            ->assign('SCHEDULE_ASSIGNEES', $assignees)
            ->assign('SCHEDULE_EMBEDDED', $embedded)
            ->assign('SCHEDULE_JSON', json_encode($data, JSON_THROW_ON_ERROR));

        return $viewer->view($embedded ? 'ScheduleContents.tpl' : 'Schedule.tpl', 'Project', true);
    }

    public function getHeaderScripts(Vtiger_Request $request): array
    {
        return array_merge(parent::getHeaderScripts($request), $this->checkAndConvertJsScripts([
            '~/vendor/fullcalendar/fullcalendar/lib/main.js',
            'modules.Project.resources.Schedule',
        ]));
    }

    public function getHeaderCss(Vtiger_Request $request): array
    {
        return array_merge(parent::getHeaderCss($request), $this->checkAndConvertCssStyles([
            '~/vendor/fullcalendar/fullcalendar/lib/main.css',
            '~/layouts/d1/modules/Project/resources/Schedule.css',
        ]));
    }
}

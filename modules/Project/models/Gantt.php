<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o.
 * Licensed under the GNU AGPL v3 License. See LICENSE-AGPLv3.txt.
 */

class Project_Gantt_Model extends Vtiger_Base_Model
{
    public function getLists(): array
    {
        return array_intersect_key(CustomView_Record_Model::getAllByGroup('Project'), array_flip(['Default', 'Mine', 'Shared']));
    }

    public function getListId(int $requestedId): int
    {
        $customView = new CustomView();
        $listId = $requestedId ?: (int)$customView->getViewId('Project');

        foreach ($this->getLists() as $lists) {
            foreach ($lists as $list) {
                if ((int)$list->getId() === $listId && $customView->isPermittedCustomView($listId, 'List', 'Project') === 'yes') {
                    return $listId;
                }
            }
        }

        throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
    }

    public function getAssigneeOptions(): array
    {
        $selector = new Core_AssigneeSelect_Model();
        $options = $selector->getOptions('ProjectTask');
        $projectOptions = $selector->getOptions('Project');

        foreach (['users', 'groups'] as $type) {
            $owners = array_column($options[$type], null, 'id') + array_column($projectOptions[$type], null, 'id');
            $options[$type] = array_values($owners);
        }

        return $options;
    }

    public function getPage(int $listId, int $page): array
    {
        $paging = new Vtiger_Paging_Model();
        $paging->set('page', max(1, $page));
        $paging->set('viewid', $listId);
        $list = Vtiger_ListView_Model::getInstance('Project', $this->getListId($listId), ['id']);
        $totalCount = (int)$list->getListViewCount();
        $pageCount = max(1, (int)ceil($totalCount / $paging->getPageLimit()));
        $paging->set('page', min($paging->getCurrentPage(), $pageCount));
        $projects = $list->getListViewEntries($paging);
        $chart = new Project_Chart_Model();
        $data = $links = [];
        $today = '';

        foreach ($projects as $id => $entry) {
            if (!Users_Privileges_Model::isPermitted('Project', 'DetailView', $id)) {
                continue;
            }

            $project = Vtiger_Record_Model::getInstanceById($id, 'Project');
            $projectChart = $chart->getChartRows($project);
            $dateWarning = $this->getProjectDateWarning($project);
            $hasInvalidDates = $this->hasInvalidProjectDates($project);
            $today = $projectChart['today'];
            $rootId = 'project_' . $id;
            $nameField = $project->getModule()->getField('projectname');
            $ownerField = $project->getModule()->getField('assigned_user_id');
            $name = $nameField && $nameField->isViewable() ? decode_html((string)$project->get('projectname')) : vtranslate('SINGLE_Project', 'Project');
            $rows = $projectChart['data'];
            $hasRoot = in_array($rootId, array_column($rows, 'id'), true);
            $isUnscheduledProject = !$rows || $this->isProjectUndated($projectChart);

            // These fallback dates belong only to the diagram, never to the persisted project.
            if (!$hasRoot) {
                $range = $this->getProjectDisplayRange($projectChart);
                array_unshift($rows, [
                    'id' => $rootId, 'recordid' => (int)$id, 'module' => 'Project', 'text' => $name,
                    'start_date' => $range['start'], 'end_date' => $range['end'],
                    'type' => 'task', 'is_project_range' => true, 'color' => '#64748b',
                    'is_unscheduled' => $isUnscheduledProject,
                ]);
            }

            $projectStart = array_column($rows, 'start_date', 'id')[$rootId];

            foreach ($projectChart['unscheduled'] as $row) {
                $row['start_date'] = $projectStart;
                $row['end_date'] = $projectStart;
                $row['is_unscheduled'] = true;
                $rows[] = $row;
            }

            $chart->setTaskParents($rows, $rootId);

            foreach ($rows as $row) {
                if ($row['id'] === $rootId) {
                    $row['date_warning'] = $dateWarning;
                    $row['has_invalid_dates'] = $hasInvalidDates;
                    $row['owner_id'] = $ownerField && $ownerField->isViewable() ? (string)$project->get('assigned_user_id') : '';
                }

                $row['open'] = false;
                $data[] = $row;
            }

            $links = array_merge($links, $projectChart['links']);
        }

        return ['data' => $data, 'links' => $links, 'today' => $today,
            'page' => $paging->getCurrentPage(), 'limit' => $paging->getPageLimit(),
            'has_previous' => $paging->getCurrentPage() > 1, 'has_next' => $paging->isNextPageExists(),
            'range_start' => $paging->getRecordStartRange(), 'range_end' => $paging->getRecordEndRange(),
            'total_count' => $totalCount, 'page_count' => $pageCount,
            'project_count' => count($projects)];
    }

    public function getProjectDisplayRange(array $chart): array
    {
        if ($this->isProjectUndated($chart)) {
            return ['start' => $chart['today'], 'end' => $chart['today']];
        }

        foreach (['ProjectTask', 'ProjectMilestone'] as $module) {
            $rows = array_filter($chart['data'], static fn(array $row): bool => $row['module'] === $module);

            if ($rows) {
                return ['start' => min(array_column($rows, 'start_date')),
                    'end' => max(array_column($rows, 'end_date'))];
            }
        }

        $date = $chart['project_start'] ?: $chart['project_end'] ?: $chart['today'];

        return ['start' => $date, 'end' => $date];
    }

    public function isProjectUndated(array $chart): bool
    {
        return $chart['project_start'] === '' && $chart['project_end'] === '';
    }

    public function getProjectDateWarning(Project_Record_Model $project): string
    {
        if ($this->hasInvalidProjectDates($project)) {
            return vtranslate('LBL_GANTT_INVALID_PROJECT_DATES', 'Project');
        }

        $warnings = [];
        $chart = new Project_Chart_Model();

        foreach (['startdate' => 'LBL_MISSING_START_DATE', 'targetenddate' => 'LBL_MISSING_END_DATE'] as $name => $label) {
            $field = $project->getModule()->getField($name);

            if (!$field || !$field->isViewable()) {
                continue;
            }

            if ($chart->isMissingDate((string)$project->get($name))) {
                $warnings[] = vtranslate($label, 'Project');
            }
        }

        return implode('; ', $warnings);
    }

    public function hasInvalidProjectDates(Project_Record_Model $project): bool
    {
        $dates = [];
        $chart = new Project_Chart_Model();

        foreach (['startdate', 'targetenddate'] as $name) {
            $field = $project->getModule()->getField($name);

            if (!$field || !$field->isViewable()) {
                return false;
            }

            $date = (string)$project->get($name);

            if ($chart->isMissingDate($date)) {
                return false;
            }

            $dates[$name] = $date;
        }

        return !$chart->hasDateRange($dates['startdate'], $dates['targetenddate']);
    }
}

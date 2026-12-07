<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */
class Project_Schedule_Model extends Vtiger_Base_Model
{
    public function getEmployees(): array
    {
        $options = $this->getAssigneeOptions();

        return array_merge($options['users'], $options['groups']);
    }

    public function getAssigneeOptions(): array
    {
        return (new Core_AssigneeSelect_Model())->getOptions('ProjectTask');
    }

    public function getProjectSelection(int $projectId, int $listId = 0, int $page = 1): array
    {
        $selection = ['projects' => [], 'page' => 1, 'page_count' => 1, 'listid' => 0];

        if ($projectId) {
            $this->validateProject($projectId);
            $ids = [$projectId];
        } else {
            $lists = new Project_Gantt_Model();
            $listId = $lists->getListId($listId);
            $list = Vtiger_ListView_Model::getInstance('Project', $listId, ['id']);
            $list->set('stable_schedule_paging', true);
            $paging = new Vtiger_Paging_Model();
            $count = (int)$list->getListViewCount();
            $pageCount = max(1, (int)ceil($count / $paging->getPageLimit()));
            $paging->set('page', min(max(1, $page), $pageCount));
            $paging->set('viewid', $listId);
            $ids = array_keys($list->getListViewEntries($paging));
            $selection = ['projects' => [], 'page' => $paging->getCurrentPage(), 'page_count' => $pageCount, 'listid' => $listId];
        }

        if (!$ids || !$this->hasVisibleFields('Project', ['projectname'])) {
            return $selection;
        }

        $fields = ['id', 'projectname'];

        foreach (['startdate', 'targetenddate'] as $name) {
            if ($this->hasVisibleFields('Project', [$name])) {
                $fields[] = $name;
            }
        }

        $query = Core_QueryGenerator_Model::getInstance('Project');
        $query->setFields($fields);
        $query->addRecordIdsCondition($ids);
        $selection['projects'] = $this->getPermittedRows('Project', $query->getProjectedRows());

        return $selection;
    }

    protected function hasVisibleFields(string $moduleName, array $fields): bool
    {
        $module = Vtiger_Module_Model::getInstance($moduleName);

        if (!$module || !$module->isActive() || !Users_Privileges_Model::isPermitted($moduleName, 'DetailView')) {
            return false;
        }

        foreach ($fields as $name) {
            $field = $module->getField($name);

            if (!$field || !$field->isViewable()) {
                return false;
            }
        }

        return true;
    }

    protected function getPermittedRows(string $moduleName, array $rows): array
    {
        $permissions = Users_Privileges_Model::getDetailViewPermissions($moduleName, array_keys($rows));

        return array_filter($rows, static fn(int $id): bool => $permissions[$id] ?? false, ARRAY_FILTER_USE_KEY);
    }

    public function validateProject(int $projectId): Project_Record_Model
    {
        if ($projectId < 1 || getSalesEntityType($projectId) !== 'Project' || !isRecordExists($projectId)
            || !Users_Privileges_Model::isPermitted('Project', 'DetailView', $projectId)) {
            throw new Exception(vtranslate('LBL_PERMISSION_DENIED'));
        }

        return Vtiger_Record_Model::getInstanceById($projectId, 'Project');
    }

    public function getTimeZone(): DateTimeZone
    {
        return new DateTimeZone(Users_Record_Model::getCurrentUserModel()->get('time_zone') ?: 'UTC');
    }

    public function getToday(): string
    {
        return (new DateTimeImmutable('now', $this->getTimeZone()))->format('Y-m-d');
    }

    public function getCalendarDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));

        return $date && $date->format('Y-m-d') === $value && $value !== '0000-00-00' ? $date : null;
    }

    public function getTaskDateRange(string $start, string $end): ?array
    {
        $from = $this->getCalendarDate($start);
        $to = $this->getCalendarDate($end);

        // A task with one date is shown on that known date; entirely undated tasks have no position.
        if (!$from && !$to) {
            return null;
        }

        $from = $from ?: $to;
        $to = $to ?: $from;

        return $to >= $from ? ['start' => $from->format('Y-m-d'), 'end' => $to->modify('+1 day')->format('Y-m-d')] : null;
    }

    protected function getTaskRows(array $projectIds, string $start, string $end, bool $wholeProject = false): array
    {
        $fields = ['projecttaskname', 'projectid', 'assigned_user_id', 'startdate', 'enddate'];

        if (!$projectIds || !$this->hasVisibleFields('ProjectTask', $fields)) {
            return [];
        }

        $module = Vtiger_Module_Model::getInstance('ProjectTask');
        $status = $module->getField('projecttaskstatus');

        if ($status && $status->isViewable()) {
            $fields[] = 'projecttaskstatus';
        }

        $base = Core_QueryGenerator_Model::getInstance('ProjectTask');
        $base->setFields(['id', ...$fields]);
        $base->addFieldValuesCondition('projectid', $projectIds);

        if ($wholeProject) {
            return $this->getPermittedRows('ProjectTask', $base->getProjectedRows());
        }

        $rows = [];

        // Three bounded projections cover spanning tasks and either known single boundary.
        foreach (['span', 'startdate', 'enddate'] as $mode) {
            $query = clone $base;

            if ($mode === 'span') {
                $query->addFieldColumnCondition('startdate', '>', '0000-00-00');
                $query->addFieldColumnCondition('startdate', '<', $end);
                $query->addFieldColumnCondition('enddate', '>=', $start);
            } else {
                $query->addFieldColumnCondition($mode, '>=', $start);
                $query->addFieldColumnCondition($mode, '<', $end);
            }

            $rows += $query->getProjectedRows();
        }

        return $this->getPermittedRows('ProjectTask', $rows);
    }

    public function getPageData(string $start, string $end, int $projectId = 0, int $listId = 0, int $page = 1): array
    {
        $from = $this->getCalendarDate($start);
        $to = $this->getCalendarDate($end);

        if (!$this->isValidPageRange($from, $to, $projectId)) {
            throw new Exception(vJSTranslate('JS_PLEASE_ENTER_VALID_DATE', 'Core'));
        }

        $selection = $this->getProjectSelection($projectId, $listId, $page);
        $projects = $selection['projects'];
        $employees = $this->getEmployees();
        $owners = array_column($employees, 'id');
        $events = [];
        $statusField = Vtiger_Module_Model::getInstance('ProjectTask')->getField('projecttaskstatus');
        $colors = $statusField && $statusField->isViewable() ? $statusField->getPicklistColors() : [];

        $bounds = [];

        foreach ($projects as $id => $project) {
            $projects[$id]['schedule_boundaries'] = $this->getProjectBoundaries($project);

            foreach ($projects[$id]['schedule_boundaries'] as $boundary => $date) {
                $bounds[] = $date;
                $bounds[] = $this->getCalendarDate($date)->modify($boundary === 'end' ? '-1 day' : '+1 day')->format('Y-m-d');
            }
        }

        foreach ($this->getTaskRows(array_keys($projects), $start, $end, $projectId > 0) as $id => $row) {
            $range = $this->getTaskDateRange((string)$row['startdate'], (string)$row['enddate']);
            $owner = (string)$row['assigned_user_id'];

            if (!$this->isTaskInScope($range, $owner, $owners, $start, $end, $projectId)) {
                continue;
            }

            $projectBounds = $projects[(int)$row['projectid']]['schedule_boundaries'];
            $bounds[] = $range['start'];
            $bounds[] = $range['end'];
            $color = (string)($colors[$row['projecttaskstatus'] ?? ''] ?? '');
            $events[] = ['id' => (string)$id, 'title' => $row['projecttaskname'], 'employee' => $owner,
                'project' => $projects[(int)$row['projectid']]['projectname'], 'projectid' => (int)$row['projectid'],
                'status' => isset($row['projecttaskstatus']) ? vtranslate($row['projecttaskstatus'], 'ProjectTask') : '',
                'status_value' => (string)($row['projecttaskstatus'] ?? ''),
                'status_color' => preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : '#3974ba',
                'project_start' => $projectBounds['start'] ?? '', 'project_end' => $projectBounds['end'] ?? '',
                'start' => $range['start'], 'end' => $range['end'], 'allDay' => true,
                'url' => 'index.php?module=ProjectTask&view=Detail&record=' . (int)$id];
        }

        $range = $projectId && $bounds ? ['start' => min($bounds), 'end' => max($bounds)] : ['start' => $start, 'end' => $end];

        if ($range['end'] <= $range['start']) {
            $range['end'] = $this->getCalendarDate($range['start'])->modify('+1 day')->format('Y-m-d');
        }

        return ['employees' => $employees, 'events' => $events, 'range' => $range,
            'projects' => array_values($projects), 'page' => $selection['page'], 'page_count' => $selection['page_count'], 'listid' => $selection['listid']];
    }

    protected function isValidPageRange(?DateTimeImmutable $from, ?DateTimeImmutable $to, int $projectId): bool
    {
        return $from && $to && $to > $from && ($projectId || $from->diff($to)->days <= 31);
    }

    protected function isTaskInScope(?array $range, string $owner, array $owners, string $start, string $end, int $projectId): bool
    {
        return $range && ($projectId || ($range['start'] < $end && $range['end'] > $start))
            && in_array($owner, $owners, true);
    }

    public function getProjectBoundaries(array $project): array
    {
        $start = $this->getCalendarDate((string)($project['startdate'] ?? ''));
        $end = $this->getCalendarDate((string)($project['targetenddate'] ?? ''));

        if ($start && $end && $end < $start) {
            return [];
        }

        $bounds = [];

        if ($start) {
            $bounds['start'] = $start->format('Y-m-d');
        }

        if ($end) {
            $bounds['end'] = $end->modify('+1 day')->format('Y-m-d');
        }

        return $bounds;
    }
}

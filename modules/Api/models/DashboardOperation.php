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
 * Returns the portal home page data: the announcement from the portal settings, counters of open items
 * (tickets, unpaid invoices, active projects), the records changed most recently, the shortcuts and the record
 * widgets of Settings → Customer Portal (Portal Home Layout), all in the contact scope.
 */
class Api_DashboardOperation_Model extends Api_PortalOperation_Model
{
    /** Number of recently changed records. */
    protected const RECENT_LIMIT = 5;

    /** Records of one widget. */
    protected const WIDGET_LIMIT = 5;

    /**
     * Shortcuts of the portal settings: key => [module, action (create or list), list filter]. A shortcut is shown
     * only for a portal module, a create shortcut only when the contact may create records.
     */
    protected const SHORTCUTS = [
        'LBL_CREATE_TICKET' => ['HelpDesk', 'create', []],
        'LBL_OPEN_TICKETS' => ['HelpDesk', 'list', ['ticketstatus' => 'Open']],
        'LBL_ADD_DOCUMENT' => ['Documents', 'create', []],
    ];

    /**
     * Counters: module => [label key, conditions [field, operator, value]] all of which must match.
     * A counter is shown only for a portal module whose fields exist.
     */
    protected const COUNTERS = [
        'HelpDesk' => ['LBL_COUNTER_OPEN_TICKETS', [['ticketstatus', '!=', 'Closed']]],
        'Invoice' => ['LBL_COUNTER_UNPAID_INVOICES', [['balance', '>', 0], ['invoicestatus', '!=', 'Cancel']]],
        'Project' => ['LBL_COUNTER_ACTIVE_PROJECTS', [['projectstatus', '!=', 'completed'], ['projectstatus', '!=', 'cancelled'], ['projectstatus', '!=', 'archived']]],
    ];

    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.dashboard';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns the portal announcement, counters of open tickets, unpaid invoices and active projects, the records changed most recently, '
            . 'and the shortcuts and record widgets of the portal settings, all limited to the signed-in contact.';
    }

    /**
     * Returns the output schema: announcement, counters and recent records.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'announcement' => ['type' => 'string'],
                'counters' => ['type' => 'array', 'description' => 'Items {module, label, count}'],
                'recent' => ['type' => 'array', 'description' => 'Recently changed records {module, id, label, date (YYYY-MM-DD in the database time zone), modified_at (ISO 8601 with offset)}, newest first'],
                'shortcuts' => ['type' => 'array', 'description' => 'Shortcuts {key, module, action: create|list, filter {field: value}, label} of the portal settings'],
                'widgets' => ['type' => 'array', 'description' => 'Record widgets {module, label, records [{module, id, label, date, modified_at}]} of the portal settings, newest records first'],
            ],
        ];
    }

    /**
     * Returns the announcement, the counters and the recently changed records of the contact.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  No parameters
     * @return array Dashboard data
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $settings = Settings_Vtiger_Module_Model::getInstance('Settings:CustomerPortal');
        $dashboardInfo = (array)$settings->getDashboardInfo()->get('dashboardInfo');
        $portalModules = array_keys($policy->getPortalModules());
        $counters = [];

        foreach (self::COUNTERS as $moduleName => [$labelKey, $conditions]) {
            if (!in_array($moduleName, $portalModules, true) || !$this->hasCounterFields($moduleName, $conditions)) {
                continue;
            }

            $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
            $policy->addQueryConditions($queryGenerator, $moduleName);

            foreach ($conditions as [$fieldName, $operator, $value]) {
                $queryGenerator->addFieldColumnCondition($fieldName, $operator, $value);
            }

            $counters[] = [
                'module' => $moduleName,
                'label' => Api_Message_Helper::translate($context, $labelKey),
                'count' => $queryGenerator->countRecords(),
            ];
        }

        return [
            'announcement' => decode_html((string)($dashboardInfo['announcement'] ?? '')),
            'counters' => $counters,
            'recent' => $this->getRecentRecords($policy, $portalModules),
            'shortcuts' => $this->getShortcuts($context, $policy, $settings->getDashboardShortcuts()),
            'widgets' => $this->getWidgets($policy, $settings->getDashboardWidgets()),
        ];
    }

    /**
     * Returns the shortcuts turned on in the portal settings that the contact can use.
     *
     * @param Core_OperationContext_Model $context   Call context (language)
     * @param Api_PortalPolicy_Model      $policy    Contact policy
     * @param array                       $shortcuts Settings: module => [key => 1 when shown]
     * @return array List of {key, module, action, filter, label}
     */
    protected function getShortcuts(Core_OperationContext_Model $context, Api_PortalPolicy_Model $policy, array $shortcuts): array
    {
        $result = [];

        foreach ($shortcuts as $keys) {
            foreach ((array)$keys as $key => $isShown) {
                [$moduleName, $action, $filter] = self::SHORTCUTS[$key] ?? ['', '', []];
                $permission = $action === 'create' ? Core_RecordScope_Model::ACTION_CREATE : Core_RecordScope_Model::ACTION_VIEW;

                if ((int)$isShown !== 1 || $moduleName === '' || !$policy->isModuleAccessible($moduleName, $permission)) {
                    continue;
                }

                $result[] = [
                    'key' => $key,
                    'module' => $moduleName,
                    'action' => $action,
                    'filter' => (object)$filter,
                    'label' => decode_html((string)Vtiger_Language_Handler::getTranslatedString($key, 'Settings:CustomerPortal', $context->getLanguage())),
                ];
            }
        }

        return $result;
    }

    /**
     * Returns the record widgets turned on in the portal settings for portal modules: the newest records of the
     * module in the contact scope (published articles of FAQ).
     *
     * @param Api_PortalPolicy_Model $policy  Contact policy
     * @param array                  $widgets Settings: module => 1 when shown
     * @return array List of {module, label, records}
     */
    protected function getWidgets(Api_PortalPolicy_Model $policy, array $widgets): array
    {
        $result = [];

        foreach ($widgets as $moduleName => $isShown) {
            if ((int)$isShown !== 1 || !$policy->isModuleAccessible((string)$moduleName, Core_RecordScope_Model::ACTION_VIEW)) {
                continue;
            }

            $result[] = [
                'module' => $moduleName,
                'label' => decode_html(vtranslate($moduleName, $moduleName)),
                'records' => $this->formatRecords($this->fetchRecentRecords($policy, (string)$moduleName, self::WIDGET_LIMIT)),
            ];
        }

        return $result;
    }

    /**
     * Tells whether all fields of the counter conditions exist in the module.
     *
     * @param string $moduleName Module name
     * @param array  $conditions Conditions [field, operator, value]
     * @return bool True when the counter can be computed
     */
    protected function hasCounterFields(string $moduleName, array $conditions): bool
    {
        $moduleModel = Vtiger_Module_Model::getInstance($moduleName);

        foreach ($conditions as [$fieldName]) {
            if (!$moduleModel->getField($fieldName)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns the records of the portal modules changed most recently, in the contact scope. Shared catalogs
     * (FAQ, Products and Services visible to all contacts) are not records of the contact and are left out.
     *
     * @param Api_PortalPolicy_Model $policy        Contact policy
     * @param array                  $portalModules Portal module names
     * @return array List of {module, id, label, date, modified_at}, newest first
     */
    protected function getRecentRecords(Api_PortalPolicy_Model $policy, array $portalModules): array
    {
        $recent = [];

        foreach ($portalModules as $moduleName) {
            if ($policy->isSharedCatalogModule($moduleName)) {
                continue;
            }

            if ($policy->isViewModule($moduleName)) {
                foreach ($policy->getViewSourceModules($moduleName) as $sourceModule) {
                    foreach ($this->fetchRecentRecords($policy, $sourceModule, self::RECENT_LIMIT) as $record) {
                        $recent[] = ['module' => $moduleName] + $record;
                    }
                }

                continue;
            }

            array_push($recent, ...$this->fetchRecentRecords($policy, $moduleName, self::RECENT_LIMIT));
        }

        usort($recent, fn(array $first, array $second) => [$second['modified'], $second['id']] <=> [$first['modified'], $first['id']]);

        return $this->formatRecords(array_slice($recent, 0, self::RECENT_LIMIT));
    }

    /**
     * Returns the most recently changed records of one module in the contact scope.
     *
     * @param Api_PortalPolicy_Model $policy     Contact policy
     * @param string                 $moduleName Module name
     * @param int                    $limit      Largest number of records
     * @return array List of ['module', 'id', 'modified'], newest first
     */
    protected function fetchRecentRecords(Api_PortalPolicy_Model $policy, string $moduleName, int $limit): array
    {
        $queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName);
        $queryGenerator->setFields(['id', 'modifiedtime']);
        $policy->addQueryConditions($queryGenerator, $moduleName);
        $queryGenerator->setOrderByColumns(['vtiger_crmentity.modifiedtime' => 'DESC', $queryGenerator->getBaseTableIndexColumn() => 'DESC']);
        $queryGenerator->setOrderByClauseRequired(true);
        $queryGenerator->setLimit($limit);
        $records = [];

        foreach ($queryGenerator->getProjectedRows() as $recordId => $row) {
            $records[] = ['module' => $moduleName, 'id' => (int)$recordId, 'modified' => (string)$row['modifiedtime']];
        }

        return $records;
    }

    /**
     * Converts recent records to the API format with their labels and dates.
     *
     * @param array $items List of ['module', 'id', 'modified']
     * @return array List of {module, id, label, date, modified_at}
     */
    protected function formatRecords(array $items): array
    {
        $records = [];

        foreach ($items as $item) {
            $modifiedAt = (string)Api_RecordData_Helper::convertDateTime($item['modified']);
            $records[] = [
                'module' => $item['module'],
                'id' => $item['id'],
                'label' => $this->getRecordLabel($item['id']),
                // date is the database date; clients show modified_at in their own time zone.
                'date' => substr($modifiedAt, 0, 10),
                'modified_at' => $modifiedAt,
            ];
        }

        return $records;
    }
}

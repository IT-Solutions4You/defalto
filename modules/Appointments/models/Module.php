<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Appointments_Module_Model extends Vtiger_Module_Model
{
    public const DEFAULT_VIEW_LIST = 'ListView';
    public const ATTACHMENTS_FIELD = 'appointment_attachments';
    public const DEFAULT_VIEW_MY_CALENDAR = 'MyCalendar';
    public const DEFAULT_VIEW_SHARED_CALENDAR = 'SharedCalendar';
    public const DEFAULT_VIEW_TEAM_CALENDAR = 'TeamCalendar';
    public const CALENDAR_DEFAULT_VIEWS = [
        self::DEFAULT_VIEW_MY_CALENDAR,
        self::DEFAULT_VIEW_SHARED_CALENDAR,
        self::DEFAULT_VIEW_TEAM_CALENDAR,
    ];

    public $todayRecordsListModel;

    protected static bool $createAttachmentsHandled = false;

    public function isCreateAttachmentsEnabled(): bool
    {
        return Core_RecordAttachments_Model::isDocumentUploadEnabled();
    }

    public function getAttachmentsField(): Vtiger_Field_Model
    {
        $blocks = $this->getBlocks();

        return Core_AttachmentUpload_UIType::getField(self::ATTACHMENTS_FIELD, $blocks['LBL_DESCRIPTION_INFORMATION'] ?? reset($blocks));
    }

    public function saveRecord(Vtiger_Record_Model $recordModel)
    {
        if ('edit' !== $recordModel->get('mode') && $this->getPendingCreateAttachments()) {
            Core_Storage_Model::getInstance()->initAttachmentFileDirectory();
        }

        return parent::saveRecord($recordModel);
    }

    public function saveCreateAttachments(int $recordId): void
    {
        $files = $this->getPendingCreateAttachments();

        if (!$files) {
            return;
        }

        // The same request can save additional occurrences of a recurring appointment.
        self::$createAttachmentsHandled = true;
        Core_RecordAttachments_Model::saveDocumentUploads($recordId, $files);
    }

    protected function getPendingCreateAttachments(): array
    {
        $files = $_FILES[self::ATTACHMENTS_FIELD] ?? [];

        if (!$files || self::$createAttachmentsHandled || !$this->isCreateAttachmentsEnabled()) {
            return [];
        }

        return Core_RecordAttachments_Model::getValidUploads($files);
    }

    public function getCalendarTypeValueIds(): array
    {
        return array_flip(Vtiger_Util_Helper::getPickListValues('calendar_type'));
    }

    public function saveCalendarTypeColor(int $valueId, string $color): void
    {
        if (!preg_match('/\A#[0-9a-fA-F]{6}\z/', $color)) {
            throw new Exception(vtranslate('INVALID PICKLIST'));
        }

        if (!in_array($valueId, $this->getCalendarTypeValueIds(), true)) {
            throw new Exception(vtranslate('INVALID PICKLIST'));
        }

        $picklistModel = new Settings_Picklist_Module_Model();
        $picklistModel->updatePicklistColor('calendar_type', $valueId, $color);
    }

    /**
     * @return string
     */
    public function getDefaultUrl(): string
    {
        if (self::isCalendarDefaultView()) {
            return 'index.php?module=Appointments&view=Calendar';
        }

        return parent::getDefaultUrl();
    }

    public function getDefaultViewName(): string
    {
        return self::isCalendarDefaultView() ? 'Calendar' : parent::getDefaultViewName();
    }

    public static function getUserDefaultView(): string
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();

        return (string)($currentUser ? $currentUser->get('defaultcalendarview') : self::DEFAULT_VIEW_LIST);
    }

    public static function isCalendarDefaultView(): bool
    {
        return in_array(self::getUserDefaultView(), self::CALENDAR_DEFAULT_VIEWS, true);
    }

    /**
     * @return array
     */
    public function getHideDays(): array
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $weekDays = [
            1 => 'Monday',
            2 => 'Tuesday',
            3 => 'Wednesday',
            4 => 'Thursday',
            5 => 'Friday',
            6 => 'Saturday',
            0 => 'Sunday',
        ];

        if (!$currentUser->isEmpty('week_days')) {
            $picklistWeekDays = array_filter(explode(' |##| ', $currentUser->get('week_days')));
        }

        if (empty($picklistWeekDays)) {
            $picklistWeekDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        }

        $hideWeekDays = array_diff($weekDays, $picklistWeekDays);

        return array_keys($hideWeekDays);
    }

    /**
     * @return string
     */
    public function getIconUrl(): string
    {
        return $this->getDefaultUrl() . '&initialView=Today';
    }

    /**
     * @return string
     */
    public function getListViewUrl(): string
    {
        if (self::isCalendarDefaultView()) {
            return 'index.php?module=Appointments&view=Calendar';
        }

        return parent::getListViewUrl();
    }

    /**
     * Filters (custom views) and tags always belong to the records list, whatever the user's default view is.
     */
    public function getFilterListViewUrl(): string
    {
        return parent::getListViewUrl();
    }

    /**
     * @return array
     */
    public function getModuleBasicLinks(): array
    {
        $basicLinks = [];

        if ('Calendar' !== $_REQUEST['view']) {
            $basicLinks[] = [
                'linktype'  => 'BASIC',
                'linklabel' => 'LBL_CALENDAR',
                'linkurl'   => 'index.php?module=Appointments&view=Calendar',
                'linkicon'  => 'fa-calendar',
            ];
        } else {
            $basicLinks[] = [
                'linktype'  => 'BASIC',
                'linklabel' => 'LBL_LIST',
                'linkurl'   => 'index.php?module=Appointments&view=List',
                'linkicon'  => 'fa-bars',
            ];
        }

        return array_merge($basicLinks, parent::getModuleBasicLinks());
    }

    /**
     * @param string|int $height
     * @param string     $type
     *
     * @return string
     */
    public function getModuleIcon($height = '', string $type = ''): string
    {
        $type = strtolower($type);
        $icons = [
            'meeting'  => 'fa-users',
            'call'     => 'fa-phone',
            'email'    => 'fa-envelope',
            'reminder' => 'fa-bell',
        ];

        if (!empty($icons[$type])) {
            return sprintf('<i style="font-size: %s;" class="fa %s"></i>', $height, $icons[$type]);
        }

        return sprintf('<i style="font-size: %s" class="fa-solid fa-calendar" title=""></i>', $height);
    }

    /**
     * @return array
     */
    public function getSettingLinks(): array
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();

        $settingsLinks = [];
        $settingsLinks[] = [
            'linktype'  => 'LISTVIEWSETTING',
            'linklabel' => 'LBL_CALENDAR_SETTINGS',
            'linkurl'   => 'index.php?module=Users&parent=Settings&view=Calendar&record=' . $currentUser->getId(),
        ];
        $settingsLinks[] = [
            'linktype'  => 'LISTVIEWSETTING',
            'linklabel' => 'LBL_INTEGRATION',
            'linkurl'   => 'index.php?module=Appointments&parent=Settings&view=Integration',
        ];

        return array_merge($settingsLinks, parent::getSettingLinks());
    }

    /**
     * @return int
     */
    public function getTodayRecordsCount(): int
    {
        $listModel = $this->getTodayRecordsListModel();

        return intval($listModel->getListViewCount());
    }

    /**
     * @return Vtiger_ListView_Model
     */
    public function getTodayRecordsListModel(bool $upcomingOnly = false)
    {
        if (!$upcomingOnly && !empty($this->todayRecordsListModel)) {
            return $this->todayRecordsListModel;
        }

        $moduleName = $this->getName();
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $queryGenerator = new Appointments_QueryGenerator_Model($moduleName, $currentUser);
        $queryGenerator->setFields(['id', 'subject', 'calendar_type', 'datetime_start', 'datetime_end', 'is_all_day']);

        /** @var Vtiger_ListView_Model $listModel */
        $listModel = Vtiger_ListView_Model::getCleanInstance($moduleName);
        $listModel->set('query_generator', $queryGenerator);

        [$utcStart, $utcEnd] = Appointments_Dates_Helper::getTodayDatabaseRangeForUser();
        $date = Appointments_Dates_Helper::getTodayDateForUser();
        $queryGenerator->addTodayCondition($date, $utcStart, $utcEnd);

        if ($upcomingOnly) {
            $queryGenerator->addUpcomingTodayCondition($date, Appointments_Dates_Helper::getCurrentDatabaseDatetime());
        }

        $queryGenerator->addCondition('calendar_status', 'Completed', 'n', 'AND');
        $queryGenerator->addCondition('calendar_status', 'Cancelled', 'n', 'AND');
        $queryGenerator->addCondition('assigned_user_id', decode_html($currentUser->getName()), 'c', 'AND');

        if (!$upcomingOnly) {
            $this->todayRecordsListModel = $listModel;
        }

        return $listModel;
    }

    public function getFirstTodayRecord()
    {
        $db = PearDatabase::getInstance();
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $listModel = $this->getTodayRecordsListModel(true);

        $controller = new ListViewController($db, $currentUser, $listModel->get('query_generator'));

        $listModel->set('module', $this);
        $listModel->set('listview_controller', $controller);
        $listModel->set('orderby', 'datetime_start');
        $listModel->set('sortorder', 'ASC');

        $pagingModel = new Vtiger_Paging_Model();
        $pagingModel->set('limit', 1);

        $records = $listModel->getListViewEntries($pagingModel);

        return !empty($records) ? array_values($records)[0] : false;
    }

    /**
     * @return bool
     */
    public function isEventTypesVisible(): bool
    {
        global $Appointments_IsEventTypesVisible;

        return false !== $Appointments_IsEventTypesVisible;
    }

    /**
     * @param Vtiger_Request $request
     *
     * @return void
     */
    public static function retrieveDefaultValuesForEdit(Vtiger_Request $request)
    {
        if ($request->isEmpty('record')) {
            $currentUser = Users_Record_Model::getCurrentUserModel();

            $request->set('calendar_status', $currentUser->get('defaulteventstatus'));
            $request->set('calendar_type', $currentUser->get('defaultactivitytype'));

            if (!$request->isEmpty('sourceModule')) {
                $referenceField = match ($request->get('sourceModule')) {
                    'Contacts' => 'contact_id',
                    'Accounts' => 'account_id',
                    default => 'parent_id',
                };

                $request->set($referenceField, (int)$request->get('sourceRecord'));
            }
        }
    }

    /**
     * @param string     $sourceModule
     * @param string     $field
     * @param int|string $record
     * @param string     $listQuery
     *
     * @return string
     */
    public function getQueryByModuleField(string $sourceModule, string $field, $record, string $listQuery): string
    {
        $db = PearDatabase::getInstance();
        $condition = ' vtiger_crmentity.crmid NOT IN (SELECT relcrmid FROM vtiger_crmentityrel WHERE crmid = ? UNION SELECT crmid FROM vtiger_crmentityrel WHERE relcrmid = ?) ';
        $params = [$record, $record];
        $condition = $db->convert2Sql($condition, $params);

        return $this->addConditionToQuery($listQuery, $condition);
    }

    public function getConfigureRelatedListFields()
    {
        $fields = parent::getConfigureRelatedListFields();
        $fields['datetime_start']  = 'datetime_start';
        $fields['calendar_type']   = 'calendar_type';
        $fields['calendar_status'] = 'calendar_status';
        $fields['is_all_day']      = 'is_all_day';

        return $fields;
    }
}

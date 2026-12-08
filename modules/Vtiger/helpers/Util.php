<?php
/*************************************************************************************
 * The contents of this file are subject to the vtiger CRM Public License Version 1.0
 * ("License"); You may not use this file except in compliance with the License
 * The Original Code is: vtiger CRM Open Source
 * The Initial Developer of the Original Code is vtiger.
 * Portions created by vtiger are Copyright (C) vtiger.
 * All Rights Reserved.
 *************************************************************************************/
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * Modifications and additions by IT-Solutions4You (ITS4YOU) are Copyright (c) IT-Solutions4You s.r.o.
 *
 * These contributions are licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

class Vtiger_Util_Helper
{
    public static array $picklistTableIds = [
        'opportunity_type'    => 'opptypeid',
        'sales_stage'         => 'sales_stage_id',
        'rating'              => 'rating_id',
        'ticketpriorities'    => 'ticketpriorities_id',
        'ticketseverities'    => 'ticketseverities_id',
        'ticketstatus'        => 'ticketstatus_id',
        'ticketcategories'    => 'ticketcategories_id',
        'salutationtype'      => 'salutationid',
        'faqstatus'           => 'faqstatus_id',
        'faqcategories'       => 'faqcategories_id',
        'recurring_frequency' => 'recurring_frequency_id',
        'payment_duration'    => 'payment_duration_id',
        'language'            => 'id',
        'recurringtype'       => 'recurringeventid',
        'duration_minutes'    => 'minutesid',
    ];

    /**
     * Function used to transform mulitiple uploaded file information into useful format.
     *
     * @param array $_files                           - ex: array( 'file' => array('name'=> array(0=>'name1',1=>'name2'),
     *                                                array('type'=>array(0=>'type1',2=>'type2'),
     *                                                ...);
     * @param type  $top
     *
     * @return array   array( 'file' => array(0=> array('name'=> 'name1','type' => 'type1'),
     *                                    array(1=> array('name'=> 'name2','type' => 'type2'),
     *                                                ...);
     */
    private static $_transformedFile = false;

    public static function transformUploadedFiles(array $_files, $top = true)
    {
        if (self::$_transformedFile) {
            return $_files;
        }
        $files = [];
        foreach ($_files as $name => $file) {
            if ($file['name']) {
                if ($top) {
                    $subName = $file['name'];
                } else {
                    $subName = $name;
                }

                if (is_array($subName)) {
                    foreach (array_keys($subName) as $key) {
                        $files[$name][$key] = [
                            'name'     => $file['name'][$key],
                            'type'     => $file['type'][$key],
                            'tmp_name' => $file['tmp_name'][$key],
                            'error'    => $file['error'][$key],
                            'size'     => $file['size'][$key],
                        ];
                        $files[$name] = self::transformUploadedFiles($files[$name], false);
                    }
                } else {
                    $files[$name] = $file;
                }
            }
        }
        self::$_transformedFile = true;

        return $files;
    }

    /**
     * Function parses date into readable format
     *
     * @param <Date Time> $dateTime
     *
     * @return <String>
     */
    public static function formatDateDiffInStrings($dateTime, $isUserFormat = false)
    {
        try {
            // http://www.php.net/manual/en/datetime.diff.php#101029
            $currentDateTime = date('Y-m-d H:i:s');

            if ($isUserFormat) {
                $dateTime = Vtiger_Datetime_UIType::getDBDateTimeValue($dateTime);
            }
            $seconds = strtotime($currentDateTime) - strtotime($dateTime);

            if ($seconds == 0) {
                return vtranslate('LBL_JUSTNOW');
            }
            if ($seconds > 0) {
                $prefix = '';
                $suffix = ' ' . vtranslate('LBL_AGO');
            } elseif ($seconds < 0) {
                $prefix = vtranslate('LBL_DUE') . ' ';
                $suffix = '';
                $seconds = -($seconds);
            }

            $minutes = floor($seconds / 60);
            $hours = floor($minutes / 60);
            $days = floor($hours / 24);
            $months = floor($days / 30);

            if ($seconds < 60) {
                return $prefix . self::pluralize($seconds, "LBL_SECOND") . $suffix;
            }
            if ($minutes < 60) {
                return $prefix . self::pluralize($minutes, "LBL_MINUTE") . $suffix;
            }
            if ($hours < 24) {
                return $prefix . self::pluralize($hours, "LBL_HOUR") . $suffix;
            }
            if ($days < 30) {
                return $prefix . self::pluralize($days, "LBL_DAY") . $suffix;
            }
            if ($months < 12) {
                return $prefix . self::pluralize($months, "LBL_MONTH") . $suffix;
            }
            if ($months > 11) {
                return $prefix . self::pluralize(floor($days / 365), "LBL_YEAR") . $suffix;
            }
        } catch (Exception $e) {
            //Not handling if failed to parse
        }
    }

    /**
     * Function returns singular or plural text
     *
     * @param <Number> $count
     * @param <String> $text
     *
     * @return <String>
     */
    public static function pluralize($count, $text)
    {
        return $count . " " . (($count == 1) ? vtranslate("$text") : vtranslate("{$text}S"));
    }

    /**
     * Function to make the input safe to be used as HTML
     */
    public static function toSafeHTML($input)
    {
        global $default_charset;

        return htmlentities((string)$input, ENT_QUOTES, $default_charset);
    }

    /**
     * Function that will strip all the tags while displaying
     *
     * @param <String> $input - html data
     *
     * @return <String> vtiger6 displayable data
     */
    public static function toVtiger6SafeHTML($input)
    {
        $allowableTags = '<a><br>';

        return strip_tags((string)$input, $allowableTags);
    }

    /**
     * Function to validate the input with given pattern.
     *
     * @param <String>  $string
     * @param <Boolean> $skipEmpty Skip the check if string is empty.
     *
     * @return <String>
     * @throws Exception
     */
    public static function validateStringForSql($string, $skipEmpty = true)
    {
        if (vtlib_purifyForSql($string, $skipEmpty)) {
            return $string;
        }

        return false;
    }

    /**
     * Function Checks the existence of the record
     *
     * @param int $recordId - module recordId
     *                      returns 0 if record exists else 1
     *
     * @throws Exception
     */
    public static function checkRecordExistance($recordId)
    {
        $adb = PearDatabase::getInstance();
        $result = $adb->pquery('SELECT deleted FROM vtiger_crmentity WHERE crmid=?', [$recordId]);

        return $adb->num_rows($result) ? (int)$adb->query_result($result, 0, 'deleted') : 1;
    }

    /**
     * Function to parses date into string format
     *
     * @param <Date> $date
     * @param <Time> $time
     *
     * @return <String>
     */
    public static function formatDateIntoStrings($date, $time = false)
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $dateTimeInUserFormat = Vtiger_Datetime_UIType::getDisplayDateTimeValue($date . ' ' . $time);

        [$dateInUserFormat, $timeInUserFormat] = explode(' ', $dateTimeInUserFormat);
        [$hours, $minutes, $seconds] = explode(':', $timeInUserFormat);

        $displayTime = $hours . ':' . $minutes;
        if ($currentUser->get('hour_format') === '12') {
            $displayTime = Vtiger_Time_UIType::getTimeValueInAMorPM($displayTime);
        }

        $today = Vtiger_Date_UIType::getDisplayDateValue(date('Y-m-d H:i:s'));
        $tomorrow = Vtiger_Date_UIType::getDisplayDateValue(date('Y-m-d H:i:s', strtotime('tomorrow')));

        if ($dateInUserFormat == $today) {
            $formatedDate = vtranslate('LBL_TODAY');
            if ($time) {
                $formatedDate .= ' ' . vtranslate('LBL_AT') . ' ' . $displayTime;
            }
        } elseif ($dateInUserFormat == $tomorrow) {
            $formatedDate = vtranslate('LBL_TOMORROW');
            if ($time) {
                $formatedDate .= ' ' . vtranslate('LBL_AT') . ' ' . $displayTime;
            }
        } else {
            /**
             * To support strtotime() for 'mm-dd-yyyy' format the separator should be '/'
             * For more referrences
             * http://php.net/manual/en/datetime.formats.date.php
             */
            if ($currentUser->get('date_format') === 'mm-dd-yyyy') {
                $dateInUserFormat = str_replace('-', '/', $dateInUserFormat);
            } elseif ($currentUser->get('date_format') === 'dd/mm/yyyy') {
                $dateArray = explode('/', $dateInUserFormat);
                $temp = $dateArray[0];
                $dateArray[0] = $dateArray[1];
                $dateArray[1] = $temp;
                $dateInUserFormat = implode('/', $dateArray);
            }

            $date = strtotime($dateInUserFormat);
            $formatedDate = vtranslate('LBL_' . date('D', $date)) . ' ' . date('d', $date) . ' ' . vtranslate('LBL_' . date('M', $date));
            if (date('Y', $date) != date('Y')) {
                $formatedDate .= ', ' . date('Y', $date);
            }
        }

        return $formatedDate;
    }

    /**
     * Function to replace spaces with under scores
     *
     * @param <String> $string
     *
     * @return <String>
     */
    public static function replaceSpaceWithUnderScores($string)
    {
        return str_replace(' ', '_', $string);
    }

    public static function getRecordName($recordId, $checkDelete = false)
    {
        if ($recordId == 0) {
            /**
             * In List view for reference field we are setting raw value in the dom element
             * If we don't have any value for that field then raw value will be 0
             */
            return false;
        }
        $adb = PearDatabase::getInstance();

        $query = 'SELECT label from vtiger_crmentity where crmid=?';
        if ($checkDelete) {
            $query .= ' AND deleted=0';
        }
        $result = $adb->pquery($query, [$recordId]);

        $num_rows = $adb->num_rows($result);
        if ($num_rows) {
            return $adb->query_result($result, 0, 'label');
        }

        return false;
    }

    public static function getRecordId($recordName, $module = [], $checkDelete = false)
    {
        $adb = PearDatabase::getInstance();

        if (!is_array($module)) {
            $module = [$module];
        }

        $query = 'SELECT crmid from vtiger_crmentity where label=?';
        $params = [$recordName];
        if (!empty($module)) {
            $query .= ' AND setype IN (' . generateQuestionMarks($module) . ')';
            $params = array_merge($params, $module);
        }
        if ($checkDelete) {
            $query .= ' AND deleted=0';
        }
        $result = $adb->pquery($query, $params);

        $num_rows = $adb->num_rows($result);
        if ($num_rows) {
            return $adb->query_result($result, 0, 'crmid');
        }

        return false;
    }

    /**
     * Function to parse dateTime into Days
     *
     * @param <DateTime> $dateTime
     *
     * @return <String>
     */
    public static function formatDateTimeIntoDayString($dateTime, $skipConversion = false)
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $dateTimeInUserFormat = $dateTime;
        if (!$skipConversion) {
            $dateTimeInUserFormat = Vtiger_Datetime_UIType::getDisplayDateTimeValue($dateTime);
        }

        [$dateInUserFormat, $timeInUserFormat, $meridiem] = array_pad(explode(' ', $dateTimeInUserFormat), 3, null);

        if ($meridiem && $currentUser->get('hour_format') === '12') {
            $displayTime = $timeInUserFormat . ' ' . $meridiem;
        } else {
            [$hours, $minutes, $seconds] = explode(':', $timeInUserFormat);
            $displayTime = $hours . ':' . $minutes;

            if ($currentUser->get('hour_format') === '12') {
                $displayTime = Vtiger_Time_UIType::getTimeValueInAMorPM($displayTime);
            }
        }

        /**
         * To support strtotime() for 'mm-dd-yyyy' format the separator should be '/'
         * For more referrences
         * http://php.net/manual/en/datetime.formats.date.php
         */
        if ($currentUser->get('date_format') === 'mm-dd-yyyy') {
            $dateInUserFormat = str_replace('-', '/', $dateInUserFormat);
        } elseif ($currentUser->get('date_format') === 'dd/mm/yyyy') {
            // strtotime expects the format m/d/y making changes to its convenient
            $dateArray = explode('/', $dateInUserFormat);
            $temp = $dateArray[0];
            $dateArray[0] = $dateArray[1];
            $dateArray[1] = $temp;
            $dateInUserFormat = implode('/', $dateArray);
        }

        $date = strtotime($dateInUserFormat);
        //Adding date details
        $formatedDate = vtranslate('LBL_' . date('D', $date)) . ', ' . vtranslate('LBL_' . date('M', $date)) . ' ' . date('d', $date) . ', ' . date('Y', $date);
        //Adding time details
        $formatedDate .= ' ' . vtranslate('LBL_AT') . ' ' . $displayTime;

        return $formatedDate;
    }

    /**
     * Function to get picklist key for a picklist
     */
    public static function getPickListId($fieldName)
    {
        return self::$picklistTableIds[$fieldName] ?? $fieldName . 'id';
    }

    /**
     * Function which will give the picklist values for a field
     *
     * @param type $fieldName -- string
     *
     * @return type -- array of values
     */
    public static function getPickListValues($fieldName)
    {
        $cache = Vtiger_Cache::getInstance();
        if ($cache->getPicklistValues($fieldName)) {
            return $cache->getPicklistValues($fieldName);
        }
        $db = PearDatabase::getInstance();

        $primaryKey = Vtiger_Util_Helper::getPickListId($fieldName);
        $query = 'SELECT ' . $primaryKey . ', ' . $fieldName . ' FROM vtiger_' . $fieldName . ' order by sortorderid';
        $values = [];
        $result = $db->pquery($query, []);
        $num_rows = $db->num_rows($result);
        for ($i = 0; $i < $num_rows; $i++) {
            //Need to decode the picklist values twice which are saved from old ui
            $values[$db->query_result($result, $i, $primaryKey)] = decode_html(decode_html($db->query_result($result, $i, $fieldName)));
        }
        $cache->setPicklistValues($fieldName, $values);

        return $values;
    }

    /**
     * Function gets the CRM's base Currency information
     * @return Array
     */
    public static function getBaseCurrency()
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT * FROM vtiger_currency_info WHERE defaultid < 0', []);
        if ($db->num_rows($result)) {
            return $db->query_result_rowdata($result, 0);
        }
    }

    /**
     * Function to get role based picklist values
     *
     * @param <String>  $fieldName
     * @param <Integer> $roleId
     *
     * @return <Array> list of role based picklist values
     */
    public static function getRoleBasedPicklistValues($fieldName, $roleId)
    {
        if (Vtiger_Cache::get('PicklistRoleBasedValues', $fieldName . $roleId)) {
            return Vtiger_Cache::get('PicklistRoleBasedValues', $fieldName . $roleId);
        }
        $db = PearDatabase::getInstance();

        $query = "SELECT $fieldName
				  FROM vtiger_$fieldName
					  INNER JOIN vtiger_role2picklist on vtiger_role2picklist.picklistvalueid = vtiger_$fieldName.picklist_valueid
				  WHERE roleid=? and picklistid in (select picklistid from vtiger_picklist) order by sortorderid";
        $result = $db->pquery($query, [$roleId]);
        $picklistValues = [];
        if ($db->num_rows($result) > 0) {
            while ($row = $db->fetch_array($result)) {
                //Need to decode the picklist values twice which are saved from old ui
                $picklistValues[$row[$fieldName]] = decode_html(decode_html($row[$fieldName]));
            }
        }
        Vtiger_Cache::set('PicklistRoleBasedValues', $fieldName . $roleId, $picklistValues);

        return $picklistValues;
    }

    /**
     * Function to sanitize the uploaded file name
     *
     * @param <String> $fileName
     * @param <Array>  $badFileExtensions
     *
     * @return <String> sanitized file name
     */
    public static function sanitizeUploadFileName($fileName, $badFileExtensions = false)
    {
        if (!$badFileExtensions) {
            $badFileExtensions = vglobal('upload_badext');
        }
        $fileName = preg_replace('/[\s#%&]+/', '_', $fileName);//replace space,#,%,& with _ in filename
        $fileName = rtrim($fileName, '\\/<>?*:"<>|');

        $fileNameParts = explode('.', $fileName);
        $countOfFileNameParts = php7_count($fileNameParts);
        $badExtensionFound = false;

        for ($i = 0; $i < $countOfFileNameParts; $i++) {
            $partOfFileName = $fileNameParts[$i];
            if (in_array(strtolower($partOfFileName), $badFileExtensions)) {
                $badExtensionFound = true;
                $fileNameParts[$i] = $partOfFileName . 'file';
            }
        }

        $newFileName = implode('.', $fileNameParts);
        if ($badExtensionFound) {
            $newFileName .= ".txt";
        }

        $newFileName = ltrim(basename(' ' . $newFileName));//allowed filename like UTF-8 characters

        return $newFileName;
    }

    /**
     * Function to get maximum upload size
     * @return <Float> maximum upload size
     */
    public static function getMaxUploadSize()
    {
        return self::getUploadSizeInMegabytes((float)vglobal('upload_maxsize'));
    }

    public static function getUploadSizeInMegabytes(float $size): float
    {
        // Legacy config.inc.php files store bytes; current settings store MB.
        return $size >= 1048576 ? $size / 1048576 : $size;
    }

    /**
     * Function to get maximum upload size in bytes
     * @return <Float> maximum upload size
     */
    public static function getMaxUploadSizeInBytes()
    {
        return (self::getMaxUploadSize() * 1024 * 1024);
    }

    /**
     * Returns the effective PHP server upload limit in MB (min of upload_max_filesize and post_max_size).
     * Returns 0 if the limit cannot be determined or is unlimited.
     * @return int
     */
    public static function getServerUploadLimitMB(): int
    {
        $parseSize = function (string $size): int {
            $size = trim($size);
            if ($size === '' || $size === '0') {
                return 0;
            }
            $unit = strtolower($size[strlen($size) - 1]);
            $bytes = (int) $size;
            switch ($unit) {
                case 'g': $bytes *= 1024;
                // fall through
                case 'm': $bytes *= 1024;
                // fall through
                case 'k': $bytes *= 1024;
            }
            return $bytes;
        };

        $uploadMax = $parseSize(ini_get('upload_max_filesize'));
        $postMax   = $parseSize(ini_get('post_max_size'));

        if ($uploadMax === 0 && $postMax === 0) {
            return 0;
        }
        if ($uploadMax === 0) {
            return (int) floor($postMax / (1024 * 1024));
        }
        if ($postMax === 0) {
            return (int) floor($uploadMax / (1024 * 1024));
        }

        return (int) floor(min($uploadMax, $postMax) / (1024 * 1024));
    }

    /**
     * Function to get Owner name for ownerId
     *
     * @param <Integer> $ownerId
     *
     * @return <String> $ownerName
     */
    public static function getOwnerName($ownerId)
    {
        $cache = Vtiger_Cache::getInstance();
        if ($cache->hasOwnerDbName($ownerId)) {
            return $cache->getOwnerDbName($ownerId);
        }

        $ownerModel = Users_Record_Model::getInstanceById($ownerId, 'Users');
        $userName = $ownerModel->get('user_name');
        $ownerName = '';
        if ($userName) {
            $ownerName = $userName;
        } else {
            $ownerModel = Settings_Groups_Record_Model::getInstance($ownerId);
            if (!empty($ownerModel)) {
                $ownerName = $ownerModel->getName();
            }
        }
        if (!empty($ownerName)) {
            $cache->setOwnerDbName($ownerId, $ownerName);
        }

        return $ownerName;
    }

    /**
     * Function decodes the utf-8 characters
     *
     * @param <String> $string
     *
     * @return <String>
     */
    public static function getDecodedValue($string)
    {
        return html_entity_decode($string, ENT_COMPAT, 'UTF-8');
    }

    public static function getActiveAdminCurrentDateTime()
    {
        global $default_timezone;
        $admin = Users::getActiveAdminUser();
        $adminTimeZone = $admin->time_zone;
        @date_default_timezone_set($adminTimeZone);
        $date = date('Y-m-d H:i:s');
        @date_default_timezone_set($default_timezone);

        return $date;
    }

    /**
     * Function to get Creator of this record
     *
     * @param <Integer> $recordId
     *
     * @return <Integer>
     */
    public static function getCreator($recordId)
    {
        $cache = Vtiger_Cache::getInstance();
        if ($cache->hasCreator($recordId)) {
            return $cache->getCreator($recordId);
        }

        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT creator_user_id FROM vtiger_crmentity WHERE crmid = ?', [$recordId]);
        $creatorId = $db->query_result($result, 0, 'creator_user_id');

        if ($creatorId) {
            $cache->setCreator($recordId, $creatorId);
        }

        return $creatorId;
    }

    /**
     * Function to get the datetime value in user preferred hour format
     *
     * @param <DateTime>           $dateTime
     * @param <Vtiger_Users_Model> $userObject
     *
     * @return <String> date and time with hour format
     */
    public static function convertDateTimeIntoUsersDisplayFormat($dateTime, $userObject = null)
    {
        require_once 'includes/runtime/LanguageHandler.php';
        require_once 'includes/runtime/Globals.php';
        if ($userObject) {
            $userModel = Users_Privileges_Model::getInstanceFromUserObject($userObject);
        } else {
            $userModel = Users_Privileges_Model::getCurrentUserModel();
        }

        $date = new DateTime($dateTime);
        $dateTimeField = new DateTimeField($date->format('Y-m-d H:i:s'));

        $date = $dateTimeField->getDisplayDate($userModel);
        $time = $dateTimeField->getDisplayTime($userModel);

        if ($userModel->get('hour_format') == '12') {
            $time = Vtiger_Time_UIType::getTimeValueInAMorPM($time);
        }

        return $date . ' ' . $time;
    }

    /**
     * Function to get the time value in user preferred hour format
     *
     * @param <Time>               $time
     * @param <Vtiger_Users_Model> $userObject
     *
     * @return <String> time with hour format
     */
    public static function convertTimeIntoUsersDisplayFormat($time, $userObject = null)
    {
        require_once 'includes/runtime/LanguageHandler.php';
        require_once 'includes/runtime/Globals.php';
        if ($userObject) {
            $userModel = Users_Privileges_Model::getInstanceFromUserObject($userObject);
        } else {
            $userModel = Users_Privileges_Model::getCurrentUserModel();
        }

        if ($userModel->get('hour_format') == '12') {
            $time = Vtiger_Time_UIType::getTimeValueInAMorPM($time);
        }

        return $time;
    }

    /**
     * Function gets the CRM's base Currency information according to user preference
     * @return Array
     */
    public static function getUserCurrencyInfo()
    {
        $db = PearDatabase::getInstance();
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $result = $db->pquery('SELECT * FROM vtiger_currency_info WHERE id = ?', [$currentUser->get('currency_id')]);
        if ($db->num_rows($result)) {
            return $db->query_result_rowdata($result, 0);
        }
    }

    public static function getGroupsIdsForUsers($userId)
    {
        vimport('~~/include/utils/GetUserGroups.php');

        $userGroupInstance = new GetUserGroups();
        $userGroupInstance->getAllUserGroups($userId);

        return $userGroupInstance->user_groups;
    }

    public static function transferListSearchParamsToFilterCondition($listSearchParams, $moduleModel)
    {
        if (empty($listSearchParams)) {
            $listSearchParams = [];
        }
        $advFilterConditionFormat = [];
        $groupIterator = 0;
        foreach ($listSearchParams as $groupInfo) {
            if (empty($groupInfo)) {
                // Preserve the source group's AND/OR position without emitting an empty SQL group.
                $groupIterator++;
                continue;
            }
            $groupConditionInfo = [];
            $groupColumnsInfo = [];
            $groupConditionGlue = strtolower($groupInfo['condition'] ?? ($groupIterator === 1 ? 'or' : 'and'));
            if (!in_array($groupConditionGlue, ['and', 'or'], true)) {
                $groupConditionGlue = 'and';
            }
            $groupFields = $groupInfo;
            unset($groupFields['condition']);
            foreach ($groupFields as $fieldSearchInfo) {
                if (!is_array($fieldSearchInfo)) {
                    continue;
                }
                $advFilterFieldInfoFormat = [];
                $fieldName = $fieldSearchInfo[0];
                preg_match('/(\w+) ; \((\w+)\) (\w+)/', $fieldName, $matches);
                if (php7_count($matches) != 0) {
                    [$full, $referenceParentField, $referenceModule, $referenceFieldName] = $matches;
                    $referenceModuleModel = Vtiger_Module_Model::getInstance($referenceModule);
                    $fieldInfo = Vtiger_Field_Model::getInstance($referenceFieldName, $referenceModuleModel);
                    $fieldInfo->set('reference_fieldname', $fieldName);
                } else {
                    $fieldInfo = $moduleModel->getField($fieldName);
                    $referenceModule = $moduleModel->getName();
                    $referenceFieldName = $fieldName;
                }

                $operator = $fieldSearchInfo[1];
                $fieldValue = $fieldSearchInfo[2];

                // Values stay in display format; the shared module filter normalizes
                // both quick and saved conditions at the query-generator boundary.
                if ($fieldInfo) {
                    $columnName = $fieldInfo->getCustomViewColumnName();
                }
                $advFilterFieldInfoFormat['columnname'] = $columnName;
                $advFilterFieldInfoFormat['comparator'] = $operator;
                $advFilterFieldInfoFormat['value'] = $fieldValue;
                $fieldConditionGlue = strtolower($fieldSearchInfo[3] ?? $groupConditionGlue);
                $advFilterFieldInfoFormat['column_condition'] = in_array($fieldConditionGlue, ['and', 'or'], true)
                    ? $fieldConditionGlue
                    : $groupConditionGlue;
                $groupColumnsInfo[] = $advFilterFieldInfoFormat;
            }
            $noOfConditions = php7_count($groupColumnsInfo);

            if ($noOfConditions === 0) {
                $groupIterator++;
                continue;
            }

            //to remove the last column condition
            $groupColumnsInfo[$noOfConditions - 1]['column_condition'] = '';
            $groupConditionInfo['columns'] = $groupColumnsInfo;
            $groupConditionInfo['condition'] = $groupConditionGlue;
            $advFilterConditionFormat[] = $groupConditionInfo;
            $groupIterator++;
        }
        //We aer removing last condition since this condition if there is next group and this is the last group
        unset($advFilterConditionFormat[php7_count($advFilterConditionFormat) - 1]['condition']);

        return $advFilterConditionFormat;
    }

    /***
     * Function to set the default calendar activity types for new user
     *
     * @param <Integer> $userId - id of the user
     */
    public static function setCalendarDefaultActivityTypesForUser($userId)
    {
        $db = PearDatabase::getInstance();
        $userEntries = $db->pquery('SELECT 1 FROM vtiger_calendar_user_activitytypes WHERE userid=?', [$userId]);
        if ($db->num_rows($userEntries) <= 0) {
            $queryResult = $db->pquery('SELECT id, defaultcolor FROM vtiger_calendar_default_activitytypes WHERE isdefault = ?', ['1']);
            $numRows = $db->num_rows($queryResult);
            $activityIds = [];
            for ($i = 0; $i < $numRows; $i++) {
                $row = $db->query_result_rowdata($queryResult, $i);
                $activityIds[$row['id']] = $row['defaultcolor'];
            }

            foreach ($activityIds as $activityId => $color) {
                $db->pquery(
                    'INSERT INTO vtiger_calendar_user_activitytypes (id, defaultid, userid, color) VALUES (?,?,?,?)',
                    [$db->getUniqueID('vtiger_calendar_user_activitytypes'), $activityId, $userId, $color]
                );
            }
        }
    }

    public static function getAllSkins()
    {
        return [
            'alphagrey'  => '#666666',
            'softed'     => '#1560BD',
            'bluelagoon' => '#204E81',
            'nature'     => '#008D4C',
            'woodspice'  => '#C19803',
            'orchid'     => '#C65479',
            'firebrick'  => '#E51400',
            'twilight'   => '#404952',
            'almond'     => '#894400'
        ];
    }

    public static function isUserDeleted($userid)
    {
        $db = PearDatabase::getInstance();
        $result = $db->pquery('SELECT deleted FROM vtiger_users WHERE id = ? AND (status=? OR deleted=?)', [$userid, 'Inactive', 1]);
        $count = $db->num_rows($result);
        if ($count > 0) {
            return true;
        }

        return false;
    }

    /*
    * Function used to get default value based on data type
    * @param $dataType - data type of field
    * @return returns default value for data type if match case found
    * else returns empty string
    */
    static function getDefaultMandatoryValue($dataType)
    {
        $value;
        switch ($dataType) {
            case 'date':
            case 'datetime' :
                $dateObject = new DateTime();
                $value = DateTimeField::convertToUserFormat($dateObject->format('Y-m-d'));
                break;
            case 'time' :
                $value = '00:00';
                break;
            case 'boolean':
                $value = false;
                break;
            case 'email':
                $value = '??@??.??';
                break;
            case 'url':
                $value = '???.??';
                break;
            case 'integer':
                $value = 0;
                break;
            case 'double':
                $value = 00.00;
                break;
            case 'currency':
                $value = 0.00;
                break;
            case 'reference' :
                $value = '';
                break;
            case 'picklist' :
                $value = '';
                break;
            case 'multipicklist' :
                $value = '';
                break;
            default :
                $value = '?????';
                break;
        }

        return $value;
    }

    public static function checkDbUTF8Support($conn)
    {
        global $db_type;
        if ($db_type == 'pgsql') {
            return true;
        }
        $dbvarRS = $conn->Execute("show variables like '%_database' ");
        $db_character_set = null;
        $db_collation_type = null;
        while (!$dbvarRS->EOF) {
            $arr = $dbvarRS->FetchRow();
            $arr = array_change_key_case($arr);
            switch ($arr['variable_name']) {
                case 'character_set_database' :
                    $db_character_set = $arr['value'];
                    break;
                case 'collation_database'     :
                    $db_collation_type = $arr['value'];
                    break;
            }
            // If we have all the required information break the loop.
            if ($db_character_set != null && $db_collation_type != null) {
                break;
            }
        }

        return (stristr($db_character_set, 'utf8') && stristr($db_collation_type, 'utf8'));
    }

    public static function checkDbLocalInfileSupport()
    {
        $db = PearDatabase::getInstance();
        $rs = $db->pquery("show variables like 'local_infile'", []);
        $db_local_infile = null;
        while ($arr = $db->fetch_array($rs)) {
            switch ($arr['variable_name']) {
                case 'local_infile':
                    $db_local_infile = $arr['value'];
                    break;
            }
            if ($db_local_infile != null) {
                break;
            }
        }

        return ($db_local_infile == '1' || strtolower($db_local_infile) == 'on');
    }

    /**
     * Function to get both date string and date difference string
     *
     * @param <Date Time> $dateTime
     *
     * @return <String>
     */
    public static function formatDateAndDateDiffInString($dateTime)
    {
        $currentUser = Users_Record_Model::getCurrentUserModel();
        $dateTimeInUserFormat = Vtiger_Datetime_UIType::getDisplayDateTimeValue($dateTime);

        [$dateInUserFormat, $timeInUserFormat] = explode(' ', $dateTimeInUserFormat);
        [$hours, $minutes, $seconds] = explode(':', $timeInUserFormat);

        $displayTime = $hours . ':' . $minutes;
        if ($currentUser->get('hour_format') === '12') {
            $displayTime = Vtiger_Time_UIType::getTimeValueInAMorPM($displayTime);
        }

        $today = Vtiger_Date_UIType::getDisplayDateValue(date('Y-m-d H:i:s'));

        if ($dateInUserFormat == $today) {
            $formatedDate = $displayTime;
        } else {
            /**
             * To support strtotime() for 'mm-dd-yyyy' format the separator should be '/'
             * For more referrences
             * http://php.net/manual/en/datetime.formats.date.php
             */
            if ($currentUser->get('date_format') === 'mm-dd-yyyy') {
                $dateInUserFormat = str_replace('-', '/', $dateInUserFormat);
            }

            $date = strtotime($dateInUserFormat);
            $formatedDate = date('d', $date) . ' ' . vtranslate('LBL_' . date('M', $date));
            if (date('Y', $date) != date('Y')) {
                $formatedDate = $dateInUserFormat;
            }
        }
        $dateDiffString = self::formatDateDiffInStrings($dateTime);
        $formatedDateAndDiff = $formatedDate . " (" . $dateDiffString . ")";

        return $formatedDateAndDiff;
    }

    /**
     * Function to convert PHP array to Json format.
     * This is similiar to json_encode($data, JSON_UNESCAPED_UNICODE); to work
     * in php ver < 5.4
     *
     * Refrences : http://stackoverflow.com/questions/9801533/json-encode-with-option-json-unescaped-unicode
     *             https://code.google.com/p/apns-php/issues/detail?id=22
     *
     * @param <array> $data
     *
     * @return <json> $unescapedUtf8Json
     */
    public static function toJsonWithUnescapedUtf8($data)
    {
        if (!is_array($data)) {
            $data = [$data];
        }
        $escapedUtf8Json = Zend_Json::encode($data);

        $unescapedUtf8Json = preg_replace_callback('/\\\\u([0-9a-f]{4})/i', function ($matches) {
            if (function_exists('mb_convert_encoding')) {
                return mb_convert_encoding(pack('H*', $matches[1]), 'UTF-8', 'UTF-16');
            } else {
                //Slower conversion from UTF-16 to UTF-8 (BMP Only)
                //See: http://www.cl.cam.ac.uk/~mgk25/unicode.html
                $decimal_code = hexdec($matches[1]);
                $character = "";
                if ((0x7F & $decimal_code) == $decimal_code) {
                    //UTF-8 1-byte aka ASCII
                    $first_byte = 0x7F & $decimal_code;
                    $character = chr($first_byte);
                } elseif ((0x7FF & $decimal_code) == $decimal_code) {
                    //UTF-8 2-bytes
                    $first_byte = 0xC0 | (($decimal_code >> 6) & 0x1F);
                    $second_byte = 0x80 | ($decimal_code & 0x3F);
                    $character = chr($first_byte) . chr($second_byte);
                } elseif ((0xFFFF & $decimal_code) == $decimal_code) {
                    //UTF-8 3-bytes
                    $first_byte = 0xE0 | (($decimal_code >> 12) & 0x0F);
                    $second_byte = 0x80 | (($decimal_code >> 6) & 0x3F);
                    $third_byte = 0x80 | ($decimal_code & 0x3F);
                    $character = chr($first_byte) . chr($second_byte) . chr($third_byte);
                }

                return $character;
            }
        }, $escapedUtf8Json);

        return $unescapedUtf8Json;
    }

    /*
     * Function to escape string for sql query.
     * It returns string with escaped _ and %
     */
    public static function escapeSqlString($string)
    {
        return str_replace(['\\', '_', '%'], ['\\\\', '\_', '\%'], $string);
    }

    public static function GetDirectorySize($path)
    {
        $bytestotal = 0;
        $path = realpath($path);
        if ($path !== false) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $object) {
                $bytestotal += $object->getSize();
            }
        }

        return $bytestotal;
    }

    public static function getBrowserInfo()
    {
        $u_agent = vtlib_purify($_SERVER['HTTP_USER_AGENT']);
        $bname = 'Unknown';
        $platform = 'Unknown';
        $version = "";

        //First get the platform?
        if (preg_match('/linux/i', $u_agent)) {
            $platform = 'linux';
        } elseif (preg_match('/macintosh|mac os x/i', $u_agent)) {
            $platform = 'mac';
        } elseif (preg_match('/windows|win32/i', $u_agent)) {
            $platform = 'windows';
        }

        // Next get the name of the useragent yes seperately and for good reason
        if (preg_match('/MSIE/i', $u_agent) && !preg_match('/Opera/i', $u_agent)) {
            $bname = 'Internet Explorer';
            $ub = "MSIE";
        } elseif (preg_match('/Firefox/i', $u_agent)) {
            $bname = 'Mozilla Firefox';
            $ub = "Firefox";
        } elseif (preg_match('/Chrome/i', $u_agent)) {
            $bname = 'Google Chrome';
            $ub = "Chrome";
        } elseif (preg_match('/Safari/i', $u_agent)) {
            $bname = 'Apple Safari';
            $ub = "Safari";
        } elseif (preg_match('/Opera/i', $u_agent)) {
            $bname = 'Opera';
            $ub = "Opera";
        } elseif (preg_match('/Netscape/i', $u_agent)) {
            $bname = 'Netscape';
            $ub = "Netscape";
        }

        // finally get the correct version number
        $known = ['Version', $ub, 'other'];
        $pattern = '#(?<browser>' . join('|', $known) .
            ')[/ ]+(?<version>[0-9.|a-zA-Z.]*)#';
        if (!preg_match_all($pattern, $u_agent, $matches)) {
            // we have no matching number just continue
        }

        // see how many we have
        $i = php7_count($matches['browser']);
        if ($i != 1) {
            //we will have two since we are not using 'other' argument yet
            //see if version is before or after the name
            if (strripos($u_agent, "Version") < strripos($u_agent, $ub)) {
                $version = $matches['version'][0];
            } else {
                $version = $matches['version'][1];
            }
        } else {
            $version = $matches['version'][0];
        }

        // check if we have a number
        if ($version == null || $version == "") {
            $version = "?";
        }

        $browserInfo = [
            'userAgent'   => $u_agent,
            'name'        => $bname,
            'userBrowser' => strtolower($ub),
            'version'     => $version,
            'platform'    => $platform,
            'pattern'     => $pattern
        ];

        $browserInfoModel = new Vtiger_Base_Model($browserInfo);

        return $browserInfoModel;
    }

    static function detectModulenameFromRecordId($wsrecordid)
    {
        global $adb;
        $idComponents = vtws_getIdComponents($wsrecordid);
        $result = $adb->pquery("SELECT name FROM vtiger_ws_entity WHERE id=?", [$idComponents[0]]);
        if ($result && $adb->num_rows($result)) {
            return $adb->query_result($result, 0, 'name');
        }

        return false;
    }

    static $detectFieldnamesToResolveCache = [];

    static function detectFieldnamesToResolve($module)
    {
        global $adb;

        // Cache hit?
        if (isset(self::$detectFieldnamesToResolveCache[$module])) {
            return self::$detectFieldnamesToResolveCache[$module];
        }

        $resolveUITypes = [10, 101, 116, 117, 26, 357, 50, 51, 52, 53, 57, 58, 59, 66, 68, 73, 75, 76, 77, 78, 80, 81];

        $result = $adb->pquery(
            "SELECT DISTINCT fieldname FROM vtiger_field WHERE uitype IN(" .
            generateQuestionMarks($resolveUITypes) . ") AND tabid=?",
            [$resolveUITypes, getTabid($module)]
        );
        $fieldnames = [];
        while ($resultrow = $adb->fetch_array($result)) {
            $fieldnames[] = $resultrow['fieldname'];
        }

        // Cache information
        self::$detectFieldnamesToResolveCache[$module] = $fieldnames;

        return $fieldnames;
    }

    static function resolveRecordValues(&$record, $user = null, $ignoreUnsetFields = false)
    {
        $userTypeFields = ['assigned_user_id', 'creator', 'userid', 'created_user_id', 'modifiedby'];

        if (empty($record)) {
            return $record;
        }

        $module = self::detectModulenameFromRecordId($record['id']);
        $fieldnamesToResolve = self::detectFieldnamesToResolve($module);

        if (!empty($fieldnamesToResolve)) {
            foreach ($fieldnamesToResolve as $resolveFieldname) {
                if (isset($record[$resolveFieldname]) && !empty($record[$resolveFieldname])) {
                    $fieldvalueid = $record[$resolveFieldname];

                    if (in_array($resolveFieldname, $userTypeFields)) {
                        $fieldvalue = decode_html(trim(vtws_getName($fieldvalueid, $user)));
                    } else {
                        $fieldvalue = self::fetchRecordLabelForId($fieldvalueid);
                    }
                    $record[$resolveFieldname] = $fieldvalue;
                }
            }
        }

        return $record;
    }

    static function fetchRecordLabelsForIds($recordIds)
    {
        global $adb;
        $crmIds = [];

        foreach ($recordIds as $id) {
            $idComponents = vtws_getIdComponents($id);
            $crmIds[] = $idComponents[1];
        }
        $sqlResult = $adb->pquery("SELECT crmid,label from vtiger_crmentity WHERE crmid IN (" . generateQuestionMarks($crmIds) . ") ;", $crmIds);
        $num_rows = $adb->num_rows($sqlResult);

        $labels = [];
        for ($i = 0; $i < $num_rows; $i++) {
            $crmId = $adb->query_result($sqlResult, $i, 'crmid');
            $recordId = $recordIds[array_search($crmId, $crmIds)];
            $labels[$recordId] = decode_html($adb->query_result($sqlResult, $i, 'label'));
        }

        return $labels;
    }

    static function fetchRecordLabelForId($recordId)
    {
        $recordLabels = self::fetchRecordLabelsForIds([$recordId]);

        foreach ($recordLabels as $key => $value) {
            if ($recordId == $key) {
                return $value;
            }
        }

        return null;
    }

    static function getRelatedModuleLabel($relatedModule, $parentModule = "Contacts")
    {
        global $adb;

        if (in_array($relatedModule, ['ProjectTask', 'ProjectMilestone'])) {
            $parentModule = 'Project';
        }
        $sql = "SELECT vtiger_relatedlists.label FROM vtiger_relatedlists
				INNER JOIN vtiger_tab ON vtiger_relatedlists.related_tabid =vtiger_tab.tabid WHERE vtiger_tab.name=? AND vtiger_relatedlists.tabid=?";
        $sqlResult = $adb->pquery($sql, [$relatedModule, getTabid($parentModule)]);

        if ($adb->num_rows($sqlResult) > 0) {
            $relatedModuleLabel = $adb->query_result($sqlResult, 0, 'label');
        }

        return $relatedModuleLabel;
    }

//	Source should be Zapier if record is Created from Zapier
    static function fillMandatoryFields($fieldName, $module, $source = '')
    {
        global $adb;
        $moduleModel = Vtiger_Module_Model::getInstance($module);
        $fieldModel = Vtiger_Field_Model::getInstance($fieldName, $moduleModel);
        $fieldDataType = $fieldModel->getFieldDataType();
        $defaultValue = $fieldModel->getDefaultFieldValue();

        switch ($fieldDataType) {
            case 'date'            :
                $value = $defaultValue;
                if (empty($defaultValue)) {
                    $dateObject = new DateTime();
                    $value = $dateObject->format('Y-m-d');
                }
                break;
            case 'datetime'        :
                $value = $defaultValue;
                if (empty($defaultValue)) {
                    $dateObject = new DateTime();
                    $value = DateTimeField::convertToUserFormat($dateObject->format('Y-m-d'));
                }
                break;
            case 'time'            :
                $value = '00:00:00';
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'text'            :
                $value = '?????';
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'phone'        :
                $value = '?????';
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'boolean'        :
                $value = false;
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'email'        :
                $value = '??@??.??';
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'string'        :
                $value = '?????';
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'url'            :
                $value = '???.??';
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'integer'        :
                $value = 0;
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'double'        :
                $value = 00.00;
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'currency'        :
                $value = 0.00;
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'skype'        :
                $value = '?????';
                if (!empty($defaultValue)) {
                    $value = $defaultValue;
                }
                break;
            case 'picklist'        :
                $pickListDetails = $fieldModel->getPicklistValues();
                if ($defaultValue) {
                    $value = $defaultValue;
                    break;
                }
                foreach ($pickListDetails as $key => $value) {
                    $value = $key;
                    break;
                }
                break;
            case 'multipicklist':
                $pickListDetails = $fieldModel->getPicklistValues();
                if ($defaultValue) {
                    $value = $defaultValue;
                    break;
                }
                foreach ($pickListDetails as $key => $value) {
                    $value = $key;
                    break;
                }
                break;
            case 'documentsFolder':    // get default folder wsId
                $value = vtws_getWebserviceEntityId("DocumentFolders", "1");
                break;
            case 'reference'    :
                $referenceFieldModule = $fieldModel->getReferenceList(true);
                if (php7_count($referenceFieldModule) > 0) {
                    $user = Users_Record_Model::getCurrentUserModel();
                    $referenceModule = $referenceFieldModule[0];
                    $referenceFieldModuleModel = Vtiger_Module_Model::getInstance($referenceModule);
                    $mandatoryFieldModels = $referenceFieldModuleModel->getMandatoryFieldModels();
                    $nameFields = $referenceFieldModuleModel->getNameFields();
                    $element = [];

                    foreach ($mandatoryFieldModels as $mandatoryFieldModel) {
                        $fieldName = $mandatoryFieldModel->get('name');
                        $type = $mandatoryFieldModel->getFieldDataType();
                        if ($type == 'reference') {
                            return '';
                        }

                        $fieldValue = Vtiger_Util_Helper::fillMandatoryFields($fieldName, $referenceModule);
                        $element[$fieldName] = $fieldValue;
                    }
                    $element['assigned_user_id'] = vtws_getWebserviceEntityId('Users', $user->id);

                    $fieldLabel = '';
                    foreach ($nameFields as $nameField) {
                        $fieldLabel .= $element[$nameField] . ' ';
                    }
                    $fieldLabel = trim($fieldLabel);

                    $query = "SELECT crmid FROM vtiger_crmentity WHERE label = ? AND deleted = ? AND setype = ?";
                    $result = $adb->pquery($query, [$fieldLabel, 0, $referenceModule]);

                    if ($adb->num_rows($result)) {
                        $crmid = $adb->query_result($result, 0, 'crmid');

                        return $crmid;
                    } else {
                        try {
                            if (isset($source) && !empty($source)) {
                                $element['source'] = $source;
                            }
                            if (!function_exists("vtws_create")) {
                                include_once 'include/Webservices/Create.php';
                            }
                            $entity = vtws_create($referenceModule, $element, $user);
                            $wsId = vtws_getIdComponents($entity['id']);

                            return $wsId[1];
                        } catch (Exception $ex) {
                            return '';
                        }
                    }
                } else {
                    return '';
                }
                break;
            default                :
                $value = '?????';
                break;
        }

        return $value;
    }

    public static function convertSpaceToHyphen($string)
    {
        if (!empty($string)) {
            return str_replace(" ", "-", decode_html($string));
        }

        if ('0' == $string) {
            return '0';
        }
    }

    public static function escapeCssSpecialCharacters($string)
    {
        if (!empty($string)) {
            $pattern = "/[!#$%&'()*+,.\/:;<=>?@^`~]/";

            return preg_replace($pattern, '\\\\$0', $string);
        }

        if ('0' == $string) {
            return '0';
        }
    }

    public static function getEncryptedFileName($sanitizedFileName)
    {
        $encryptedFileName = $sanitizedFileName;
        if ($sanitizedFileName) {
            $fileNameParts = explode('.', decode_html($sanitizedFileName));
            $fileType = array_pop($fileNameParts);
            $encryptedFileName = md5(md5(microtime(true)) . implode('.', $fileNameParts)) . '.' . $fileType;
        }

        return $encryptedFileName;
    }

    /**
     * Validates a field value at the shared server-side request boundary.
     *
     * @param mixed              $fieldValue
     * @param Vtiger_Field_Model $fieldModel
     *
     * @return mixed
     * @throws Exception
     */
    public static function validateFieldValue(mixed $fieldValue, Vtiger_Field_Model $fieldModel): mixed
    {
        $fieldDataType = $fieldModel->getFieldDataType();
        $fieldLabel = vtranslate($fieldModel->get('label'), $fieldModel->getModuleName());

        if ($fieldModel->isMandatory() && self::isEmptyFieldValue($fieldValue)) {
            throw new Exception($fieldLabel . ': ' . vtranslate('LBL_MANDATORY_FIELDS_ARE_EMPTY', 'Core'));
        }

        if (self::isEmptyFieldValue($fieldValue)) {
            return $fieldValue;
        }

        $scalarFieldDataTypes = ['currency', 'double', 'email', 'integer', 'multipicklist', 'number', 'percentage', 'picklist'];

        if (in_array($fieldDataType, $scalarFieldDataTypes, true) && !is_scalar($fieldValue)) {
            throw new Exception($fieldLabel . ': ' . vtranslate('JS_PLEASE_ENTER_VALID_VALUE', 'Core'));
        }

        if ('email' === $fieldDataType && false === filter_var($fieldValue, FILTER_VALIDATE_EMAIL)) {
            throw new Exception($fieldLabel . ': ' . vtranslate('JS_PLEASE_ENTER_VALID_EMAIL_ADDRESS', 'Core'));
        }

        if ('integer' === $fieldDataType && !preg_match('/^[+-]?\d+$/', (string)$fieldValue)) {
            throw new Exception($fieldLabel . ': ' . vtranslate('JS_PLEASE_ENTER_INTEGER_VALUE', 'Core'));
        }

        if (in_array($fieldDataType, ['currency', 'double', 'number', 'percentage'], true) && !is_numeric($fieldValue)) {
            throw new Exception($fieldLabel . ': ' . vtranslate('JS_PLEASE_ENTER_VALID_VALUE', 'Core'));
        }

        if (in_array($fieldDataType, ['picklist', 'multipicklist'], true)) {
            self::validatePicklistFieldValue($fieldValue, $fieldModel);
        }

        return $fieldValue;
    }

    /**
     * @param mixed $fieldValue
     *
     * @return bool
     */
    protected static function isEmptyFieldValue(mixed $fieldValue): bool
    {
        return null === $fieldValue || '' === $fieldValue || [] === $fieldValue;
    }

    /**
     * @param mixed              $fieldValue
     * @param Vtiger_Field_Model $fieldModel
     *
     * @return void
     * @throws Exception
     */
    protected static function validatePicklistFieldValue(mixed $fieldValue, Vtiger_Field_Model $fieldModel): void
    {
        $allowedValues = $fieldModel->getEditablePicklistValues();

        if (null === $allowedValues) {
            return;
        }

        $fieldValues = 'multipicklist' === $fieldModel->getFieldDataType()
            ? explode(' |##| ', (string)$fieldValue)
            : [(string)$fieldValue];

        foreach ($fieldValues as $value) {
            if (!array_key_exists($value, $allowedValues)) {
                $fieldLabel = vtranslate($fieldModel->get('label'), $fieldModel->getModuleName());

                throw new Exception($fieldLabel . ': ' . vtranslate('JS_PLEASE_ENTER_VALID_VALUE', 'Core'));
            }
        }
    }

    /**
     * @param string $startDatetime
     * @param string $endDatetime
     * @param bool   $isAllDay
     *
     * @return string
     */
    public static function formatDatesIntoTimesRange(string $startDatetime, string $endDatetime, bool $isAllDay = false): string
    {
        $todayLabel = vtranslate('LBL_TODAY');
        $todayDate = date('Y-m-d');
        $startDatetime = new DateTime($startDatetime);
        $startDatetime = $startDatetime->format('Y-m-d H:i');
        [$startDate, $startTime] = explode(' ', $startDatetime);
        $startDateIsToday = $startDate === $todayDate;

        $endDatetime = new DateTime($endDatetime);

        if ($isAllDay) {
            $endDatetime->modify('-1 days');
        }

        $endDatetime = $endDatetime->format('Y-m-d H:i');
        [$endDate, $endTime] = explode(' ', $endDatetime);
        $endDateIsToday = $endDate === $todayDate;

        $endDateLabel = date('d', strtotime($endDate)) . ' ' . date('M', strtotime($endDate));
        $startDateLabel = date('d', strtotime($startDate)) . ' ' . date('M', strtotime($startDate));

        if ($isAllDay) {
            $startTime = $endTime = '';

            if ($startDateIsToday && $endDateIsToday) {
                return $todayLabel;
            }
        } else {
            if ($startDate === $endDate) {
                $endDateLabel = '';
            }

            if ($startDateIsToday) {
                $startDateLabel = '';
            }
        }

        return trim($startDateLabel . ' ' . $startTime) . ' - ' . trim($endDateLabel . ' ' . $endTime);
    }
}

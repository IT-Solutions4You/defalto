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
 * Converts records and field metadata to the plain API format: raw values with clean types (record ids as
 * integers, dates as ISO 8601, numbers as numbers) and a translated display text without HTML.
 */
class Api_RecordData_Helper
{
    protected const MULTI_VALUE_SEPARATOR = ' |##| ';

    /**
     * Returns the API data of a record with the given fields.
     *
     * @param Vtiger_Record_Model $recordModel Record
     * @param array               $fieldNames  Fields to return
     * @return array ['id', 'module', 'label', 'fields' => [name => ['value', 'display']], an empty object when none]
     */
    public static function getRecordData(Vtiger_Record_Model $recordModel, array $fieldNames): array
    {
        $moduleModel = $recordModel->getModule();
        $fields = [];

        foreach ($fieldNames as $fieldName) {
            $fieldModel = $moduleModel->getField($fieldName);

            if ($fieldModel) {
                $fields[$fieldName] = self::getFieldData($fieldModel, $recordModel->get($fieldName), $recordModel);
            }
        }

        return [
            'id' => (int)$recordModel->getId(),
            'module' => $recordModel->getModuleName(),
            'label' => decode_html((string)$recordModel->getName()),
            'fields' => $fields ?: new stdClass(),
        ];
    }

    /**
     * Returns the raw value and the display text of one field value.
     *
     * @param Vtiger_Field_Model             $fieldModel  Field
     * @param mixed                          $value       Stored value
     * @param Vtiger_Record_Model|false|null $recordModel Record of the value, when known
     * @return array ['value' => mixed, 'display' => string]
     */
    public static function getFieldData(Vtiger_Field_Model $fieldModel, mixed $value, Vtiger_Record_Model|false|null $recordModel = null): array
    {
        $recordId = $recordModel ? $recordModel->getId() : false;
        $display = $value === null || $value === '' ? '' : $fieldModel->getDisplayValue($value, $recordId, $recordModel ?: false);

        return [
            'value' => self::convertValue($fieldModel, $value),
            'display' => self::convertToText((string)$display),
        ];
    }

    /**
     * Converts a stored value to its API type.
     *
     * @param Vtiger_Field_Model $fieldModel Field
     * @param mixed              $value      Stored value
     * @return mixed Integer ids, booleans, numbers, ISO 8601 dates, lists for multi-value fields or strings
     */
    public static function convertValue(Vtiger_Field_Model $fieldModel, mixed $value): mixed
    {
        if ($value === null || $value === '') {
            return null;
        }

        $value = decode_html((string)$value);

        return match ($fieldModel->getFieldDataType()) {
            'reference', 'owner' => (int)$value ?: null,
            'integer' => (int)$value,
            'boolean' => in_array($value, ['1', 'on', 'yes'], true),
            'double', 'currency', 'percentage' => is_numeric($value) ? $value + 0 : null,
            'date' => self::convertDate($value),
            'datetime' => self::convertDateTime($value),
            'multipicklist', 'multireference' => array_values(array_filter(explode(self::MULTI_VALUE_SEPARATOR, $value), 'strlen')),
            default => $value,
        };
    }

    /**
     * Returns the field metadata for portal.module.describe.
     *
     * @param Vtiger_Field_Model $fieldModel Field
     * @param bool               $isWritable The contact may write the field
     * @return array Field description
     */
    public static function getFieldDescription(Vtiger_Field_Model $fieldModel, bool $isWritable): array
    {
        $moduleName = $fieldModel->getModuleName();
        $type = $fieldModel->getFieldDataType();
        $description = [
            'name' => $fieldModel->getName(),
            'label' => decode_html(vtranslate($fieldModel->get('label'), $moduleName)),
            'type' => $type,
            'mandatory' => (bool)$fieldModel->isMandatory(),
            'writable' => $isWritable,
            'block' => $fieldModel->getBlockId() ? decode_html(vtranslate((string)$fieldModel->block->label, $moduleName)) : '',
        ];

        if (in_array($type, ['picklist', 'multipicklist'], true)) {
            $description['values'] = [];

            foreach ((array)$fieldModel->getPicklistValues() as $value => $label) {
                $description['values'][] = ['value' => decode_html((string)$value), 'label' => decode_html((string)$label)];
            }
        }

        if ($type === 'reference') {
            $description['referenceModules'] = array_values((array)$fieldModel->getReferenceList());
        }

        return $description;
    }

    /**
     * Returns a date-only value as YYYY-MM-DD without any time-zone conversion.
     *
     * @param string $value Stored date
     * @return string|null Date, or null for an empty date
     */
    protected static function convertDate(string $value): ?string
    {
        $date = substr($value, 0, 10);

        return $date === '0000-00-00' ? null : $date;
    }

    /**
     * Returns a stored date and time (database time zone) as ISO 8601 with its offset.
     *
     * @param string $value Stored date and time
     * @return string|null ISO 8601 date and time, or null for an empty value
     */
    protected static function convertDateTime(string $value): ?string
    {
        if (str_starts_with($value, '0000-00-00')) {
            return null;
        }

        $dateTime = date_create($value, new DateTimeZone(DateTimeField::getDBTimeZone()));

        return $dateTime ? $dateTime->format(DATE_ATOM) : null;
    }

    /**
     * Converts a display value to plain text: HTML entities decoded, tags removed, line breaks kept.
     *
     * @param string $display Display value of the field model
     * @return string Plain text
     */
    protected static function convertToText(string $display): string
    {
        $text = preg_replace('/<br\s*\/?>(\r?\n)?/i', "\n", decode_html($display));

        return trim(html_entity_decode(strip_tags((string)$text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}

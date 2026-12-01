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
 * Webservice operation `aggregate`: record counts and sums of one entity module, optionally grouped by a
 * picklist or owner field. Records and fields are limited to the session user by Core_QueryGenerator_Model;
 * this model validates the webservice input and converts values between the webservice and database formats.
 */
class Core_WebserviceAggregate_Model
{
    /** Filter operators accepted from webservice clients mapped to SQL comparison operators. */
    public const COMPARISON_OPERATORS = [
        'eq' => '=',
        'ne' => '!=',
        'lt' => '<',
        'lte' => '<=',
        'gt' => '>',
        'gte' => '>=',
    ];

    /** Field data types that can be summed. */
    public const SUM_TYPES = ['currency', 'double', 'integer'];

    /** Field data types that can be used for grouping. */
    public const GROUP_TYPES = ['picklist', 'owner'];

    /** Field data types holding webservice IDs ("24x2") in requests. */
    public const ID_TYPES = ['reference', 'owner'];

    /** Modules that must never be aggregated (credentials and other system data). */
    public const EXCLUDED_MODULES = ['Users', 'Groups', 'Currency', 'DocumentFolders', 'CompanyDetails'];

    /** Display type of system fields with special joins (tags) that would multiply sums. */
    public const DISPLAY_TYPE_SYSTEM = 6;

    /** Field holding the record currency on modules with per-record currency. */
    public const CURRENCY_FIELD = 'currency_id';

    protected string $moduleName;
    protected Core_QueryGenerator_Model $queryGenerator;
    protected bool $hasCurrencyFilter = false;

    /**
     * Creates the model for one entity module and the webservice session user.
     *
     * @param string $moduleName Module name, e.g. "Potentials".
     * @param Users $user Webservice session user.
     * @return self
     * @throws WebServiceException When the module is not an entity module the user may read.
     */
    public static function getInstance(string $moduleName, Users $user): self
    {
        $instance = new self();
        $instance->moduleName = $moduleName;
        $instance->checkModuleAccess($user);
        $instance->queryGenerator = Core_QueryGenerator_Model::getInstance($moduleName, $user);

        return $instance;
    }

    /**
     * Checks that the module is a readable entity module of the session user.
     *
     * @param Users $user Webservice session user.
     * @return void
     * @throws WebServiceException When access is denied.
     */
    protected function checkModuleAccess(Users $user): void
    {
        $types = vtws_listtypes(null, $user);
        $information = $types['information'][$this->moduleName] ?? [];
        $isReadable = in_array($this->moduleName, $types['types'], true)
            && !empty($information['isEntity'])
            && !in_array($this->moduleName, self::EXCLUDED_MODULES, true)
            && 'yes' === isPermitted($this->moduleName, 'index');

        if (!$isReadable) {
            throw new WebServiceException(WebServiceErrorCode::$ACCESSDENIED, 'Permission to perform the operation is denied');
        }
    }

    /**
     * Returns counts and sums, optionally grouped by one picklist or owner field.
     *
     * @param string $groupBy Field to group by, or an empty string for totals only.
     * @param array<string> $sumFields Numeric fields to sum.
     * @param array $filters Conditions {field, op, value} joined with AND.
     * @return array{groups?: array, total: array{count: int, sums: array<string, string>}}
     * @throws WebServiceException On an invalid field, operator or value.
     */
    public function getAggregate(string $groupBy, array $sumFields, array $filters): array
    {
        $sumFields = array_values(array_unique($sumFields));

        foreach ($filters as $filter) {
            $this->addFilter($filter);
        }

        if ('' !== $groupBy && !in_array($this->getAccessibleField($groupBy)->getFieldDataType(), self::GROUP_TYPES, true)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Field ' . $groupBy . ' cannot be used for grouping');
        }

        foreach ($sumFields as $sumField) {
            $this->checkSummableField($sumField);
        }

        $totalRows = $this->queryGenerator->getAggregateRows('', $sumFields);
        $result = [
            'total' => [
                'count' => (int)($totalRows[0]['record_count'] ?? 0),
                'sums' => $totalRows[0]['sums'] ?? array_fill_keys($sumFields, '0'),
            ],
        ];

        if ('' !== $groupBy) {
            $result['groups'] = $this->getGroups($groupBy, $this->queryGenerator->getAggregateRows($groupBy, $sumFields));
        }

        return $result;
    }

    /**
     * Returns a field the user may see and that is safe to filter, group or sum.
     *
     * @param string $fieldName Field name.
     * @return WebserviceField
     * @throws WebServiceException When the field is unknown, hidden or not supported.
     */
    protected function getAccessibleField(string $fieldName): WebserviceField
    {
        $field = $this->queryGenerator->getModuleFields()[$fieldName] ?? null;

        if (!$field || !$this->isSupportedField($field)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Unknown or unsupported field ' . $fieldName);
        }

        return $field;
    }

    /**
     * Checks whether a field can be used: no password fields and no system fields with special joins (tags).
     *
     * @param WebserviceField $field Field definition.
     * @return bool
     */
    protected function isSupportedField(WebserviceField $field): bool
    {
        return 'password' !== $field->getFieldDataType() && self::DISPLAY_TYPE_SYSTEM !== (int)$field->getDisplayType();
    }

    /**
     * Checks that a field can be summed. Currency fields of modules with a per-record currency
     * may be summed only when the request filters one currency, so that currencies are never mixed.
     *
     * @param string $fieldName Field name.
     * @return void
     * @throws WebServiceException When the field cannot be summed.
     */
    protected function checkSummableField(string $fieldName): void
    {
        $type = $this->getAccessibleField($fieldName)->getFieldDataType();

        if (!in_array($type, self::SUM_TYPES, true)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Field ' . $fieldName . ' cannot be summed');
        }

        if ('currency' === $type && $this->hasRecordCurrency() && !$this->hasCurrencyFilter) {
            throw new WebServiceException(
                WebServiceErrorCode::$INVALIDPARAMETER,
                'Sums of ' . $fieldName . ' need a filter ' . self::CURRENCY_FIELD . ' eq <currency id> because records use different currencies'
            );
        }
    }

    /**
     * Checks whether records of the module store amounts in their own currency.
     *
     * @return bool
     */
    protected function hasRecordCurrency(): bool
    {
        return isset($this->queryGenerator->getModuleFields()[self::CURRENCY_FIELD]);
    }

    /**
     * Adds one client filter to the query generator.
     *
     * @param mixed $filter Filter definition {field, op, value}.
     * @return void
     * @throws WebServiceException On an invalid filter.
     */
    protected function addFilter(mixed $filter): void
    {
        if (!is_array($filter) || !is_string($filter['field'] ?? null) || !is_string($filter['op'] ?? null)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Filter must contain field and op');
        }

        $fieldName = $filter['field'];
        $operator = $filter['op'];
        $field = $this->getAccessibleField($fieldName);
        $value = $filter['value'] ?? null;

        if (isset(self::COMPARISON_OPERATORS[$operator])) {
            $this->queryGenerator->addFieldColumnCondition($fieldName, self::COMPARISON_OPERATORS[$operator], $this->convertValue($field, $value));
            $this->hasCurrencyFilter = $this->hasCurrencyFilter || (self::CURRENCY_FIELD === $fieldName && 'eq' === $operator);
        } elseif ('contains' === $operator) {
            $this->queryGenerator->addAnyFieldContainsCondition([$fieldName], (string)$this->convertValue($field, $value));
        } elseif ('starts_with' === $operator) {
            $this->queryGenerator->addFieldStartsWithCondition($fieldName, (string)$this->convertValue($field, $value));
        } elseif ('in' === $operator) {
            if (!is_array($value)) {
                throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Operator in needs an array value for field ' . $fieldName);
            }

            $this->queryGenerator->addFieldValuesCondition($fieldName, array_map(fn($item) => $this->convertValue($field, $item), $value));
        } elseif ('empty' === $operator || 'not_empty' === $operator) {
            $this->queryGenerator->addFieldEmptyCondition($fieldName, 'empty' === $operator);
        } else {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Unsupported filter operator ' . $operator);
        }
    }

    /**
     * Converts a client value to the stored database value (webservice IDs to record IDs, booleans to 1/0).
     *
     * @param WebserviceField $field Field definition.
     * @param mixed $value Client value.
     * @return string|int|float
     * @throws WebServiceException On a malformed value.
     */
    protected function convertValue(WebserviceField $field, mixed $value): string|int|float
    {
        if (!is_scalar($value)) {
            throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Invalid value for field ' . $field->getFieldName());
        }

        $type = $field->getFieldDataType();

        if (in_array($type, self::ID_TYPES, true)) {
            [, $recordId] = array_pad(vtws_getIdComponents((string)$value), 2, '');

            if (!ctype_digit((string)$recordId)) {
                throw new WebServiceException(WebServiceErrorCode::$INVALIDPARAMETER, 'Invalid ID for field ' . $field->getFieldName());
            }

            return (int)$recordId;
        }

        if ('boolean' === $type) {
            return in_array($value, [true, 1, '1', 'true', 'on'], true) ? 1 : 0;
        }

        return is_bool($value) ? (int)$value : $value;
    }

    /**
     * Converts grouped rows to the response format with translated labels and webservice IDs.
     *
     * @param string $groupBy Group field name.
     * @param array $rows Rows from Core_QueryGenerator_Model::getAggregateRows().
     * @return array<int, array{value: string, label: string, count: int, sums: array<string, string>}>
     */
    protected function getGroups(string $groupBy, array $rows): array
    {
        $field = $this->getAccessibleField($groupBy);
        $values = array_map(fn($row) => (string)$row['group_value'], $rows);
        $labels = 'owner' === $field->getFieldDataType() ? $this->getOwnerGroupLabels($values) : $this->getPicklistGroupLabels($values);
        $groups = [];

        foreach ($rows as $row) {
            $value = (string)$row['group_value'];
            $groups[] = [
                'value' => $labels[$value]['value'] ?? $value,
                'label' => $labels[$value]['label'] ?? $value,
                'count' => $row['record_count'],
                'sums' => $row['sums'],
            ];
        }

        return $this->sortGroups($field, $groups);
    }

    /**
     * Returns webservice IDs and names of owners (users and groups), loaded in one batch per kind.
     *
     * @param array<string> $values Stored owner IDs.
     * @return array<string, array{value: string, label: string}>
     */
    protected function getOwnerGroupLabels(array $values): array
    {
        $db = PearDatabase::getInstance();
        $ids = array_values(array_filter($values, 'ctype_digit'));
        $labels = [];

        if (!$ids) {
            return $labels;
        }

        $userLabels = Vtiger_Functions::getCRMRecordLabels('Users', $ids);
        $groupIds = array_values(array_diff($ids, array_keys($userLabels)));
        $groupLabels = $groupIds ? Vtiger_Functions::getCRMRecordLabels('Groups', $groupIds) : [];
        $prefixes = [
            'Users' => VtigerWebserviceObject::fromName($db, 'Users')->getEntityId(),
            'Groups' => VtigerWebserviceObject::fromName($db, 'Groups')->getEntityId(),
        ];

        foreach (['Users' => $userLabels, 'Groups' => $groupLabels] as $ownerType => $ownerLabels) {
            foreach ($ownerLabels as $id => $label) {
                $labels[(string)$id] = ['value' => vtws_getId($prefixes[$ownerType], $id), 'label' => decode_html((string)$label)];
            }
        }

        return $labels;
    }

    /**
     * Returns translated labels of picklist values.
     *
     * @param array<string> $values Stored picklist values.
     * @return array<string, array{value: string, label: string}>
     */
    protected function getPicklistGroupLabels(array $values): array
    {
        $labels = [];

        foreach ($values as $value) {
            $labels[$value] = ['value' => $value, 'label' => vtranslate($value, $this->moduleName)];
        }

        return $labels;
    }

    /**
     * Sorts picklist groups by the picklist order; owner groups keep the database order.
     *
     * @param WebserviceField $field Group field.
     * @param array $groups Groups to sort.
     * @return array
     */
    protected function sortGroups(WebserviceField $field, array $groups): array
    {
        if ('picklist' !== $field->getFieldDataType()) {
            return $groups;
        }

        $order = array_flip(array_map(fn($item) => $item['value'], $field->getPicklistDetails()));
        usort($groups, fn($first, $second) => ($order[$first['value']] ?? PHP_INT_MAX) <=> ($order[$second['value']] ?? PHP_INT_MAX));

        return $groups;
    }
}

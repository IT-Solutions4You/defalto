<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

// The ModTracker module class (status constants, tracking settings) is not autoloaded.
include_once 'modules/ModTracker/ModTracker.php';

/**
 * Returns the change history of a record of the contact (ModTracker): when the record was created and which visible
 * fields were changed, by whom and when. Changes of fields the contact may not see are left out, an update without
 * a visible change is not listed, and values use the record format of the API (references outside the contact
 * scope are empty).
 */
class Api_RecordHistoryOperation_Model extends Api_PortalOperation_Model
{
    /**
     * Returns the operation name.
     *
     * @return string Operation name
     */
    public function getName(): string
    {
        return 'portal.records.history';
    }

    /**
     * Returns the description for API clients.
     *
     * @return string Description
     */
    public function getDescription(): string
    {
        return 'Returns the change history of a record visible to the signed-in contact, newest first: the creation and the changes of fields visible to the contact, with their previous and new values. '
            . 'Empty unless the module has history: true in portal.modules.list.';
    }

    /**
     * Returns the input schema: module, record id and paging.
     *
     * @return array Object schema
     */
    public function getInputSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['module', 'id'],
            'properties' => [
                'module' => $this->getModuleSchema(),
                'id' => $this->getRecordIdSchema(),
                'page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100000, 'default' => 1],
                'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50, 'default' => 20],
            ],
        ];
    }

    /**
     * Returns the output schema: history entries.
     *
     * @return array Object schema
     */
    public function getOutputSchema(): array
    {
        return [
            'type' => 'object',
            'description' => 'Paging is sent in meta: page, limit and total (entries with a stored change of a visible field; an update whose changes are all equal after conversion is left out of the page)',
            'properties' => [
                'entries' => [
                    'type' => 'array',
                    'description' => 'Entries {id, status: created|updated, changed_at (ISO 8601), author {name, type: user|portal}, changes [{field, label, type, previous, current}]}, newest first; '
                        . 'author type portal means a change made in the customer portal (name is empty), values use the record format, formatted and multi-line text is plain text (type text)',
                ],
            ],
        ];
    }

    /**
     * Returns one page of history entries of the record.
     *
     * @param Core_OperationContext_Model $context Call context
     * @param array                       $params  Validated parameters
     * @return array ['entries' => list]
     * @throws Exception ACCESS_DENIED or NOT_FOUND
     */
    protected function execute(Core_OperationContext_Model $context, array $params): array
    {
        $policy = $this->getPolicy($context);
        $moduleName = $params['module'];
        $recordId = (int)$params['id'];
        $policy->checkRecordAccess($recordId, $moduleName, Core_RecordScope_Model::ACTION_VIEW);
        $meta = ['page' => $params['page'], 'limit' => $params['limit'], 'total' => 0];

        // Without the history switch of Settings → Customer Portal (or tracking) the history is empty, so an older
        // portal that does not read the history flag of portal.modules.list shows no history either.
        if (!$policy->isHistoryModule($moduleName)) {
            $context->setResponseMeta($meta);

            return ['entries' => []];
        }

        $fieldNames = $policy->getFieldNames($moduleName, Core_RecordScope_Model::ACTION_VIEW);
        $historyModel = new ModTracker_Basic_Model();
        $rows = $historyModel->fetchFieldHistory($recordId, $moduleName, $fieldNames, ($params['page'] - 1) * $params['limit'], $params['limit']);
        $meta['total'] = $historyModel->countFieldHistory($recordId, $moduleName, $fieldNames);
        $context->setResponseMeta($meta);

        return ['entries' => $this->getEntries($context, $recordId, $moduleName, $rows, $fieldNames)];
    }

    /**
     * Converts history rows to entries with the changes of visible fields.
     *
     * @param Core_OperationContext_Model $context    Call context
     * @param int                         $recordId   Record id
     * @param string                      $moduleName Module of the record
     * @param array                       $rows       History rows ['id', 'whodid', 'changedon', 'status']
     * @param array                       $fieldNames Fields visible to the contact
     * @return array Entries
     */
    protected function getEntries(Core_OperationContext_Model $context, int $recordId, string $moduleName, array $rows, array $fieldNames): array
    {
        $recordModel = Vtiger_Record_Model::getInstanceById($recordId, $moduleName);
        $moduleModel = $recordModel->getModule();
        $currencyCode = Api_RecordData_Helper::getRecordCurrencyCode($moduleModel, $recordModel->get('currency_id'));
        $changes = (new ModTracker_Detail_Model())->fetchFieldChanges(array_map('intval', array_column($rows, 'id')), $fieldNames);
        $portalUserId = (int)$context->getUser()->id;
        $entries = [];

        foreach ($rows as $row) {
            $historyId = (int)$row['id'];
            $isCreated = (string)$row['status'] === (string)ModTracker::$CREATED;
            // The creation lists no initial values; the record itself shows them.
            $entryChanges = $isCreated ? [] : $this->getChanges($moduleModel, $recordId, $changes[$historyId] ?? [], $fieldNames, $currencyCode);

            if (!$isCreated && empty($entryChanges)) {
                continue;
            }

            $entries[] = [
                'id' => $historyId,
                'status' => $isCreated ? 'created' : 'updated',
                'changed_at' => Api_RecordData_Helper::convertDateTime((string)$row['changedon']),
                'author' => $this->getAuthor((int)$row['whodid'], $portalUserId),
                'changes' => $entryChanges,
            ];
        }

        return $entries;
    }

    /**
     * Returns the changes of visible fields of one entry, in the order of the visible fields.
     *
     * @param Vtiger_Module_Model $moduleModel  Module of the record
     * @param int                 $recordId     Record id
     * @param array               $fieldChanges Field name => ['prevalue', 'postvalue']
     * @param array               $fieldNames   Fields visible to the contact
     * @param string              $currencyCode Currency of money values of the record
     * @return array List of ['field', 'label', 'type', 'previous', 'current']
     */
    protected function getChanges(Vtiger_Module_Model $moduleModel, int $recordId, array $fieldChanges, array $fieldNames, string $currencyCode): array
    {
        $changes = [];

        foreach ($fieldNames as $fieldName) {
            $fieldModel = isset($fieldChanges[$fieldName]) ? $moduleModel->getField($fieldName) : false;

            if (!$fieldModel) {
                continue;
            }

            $previous = $this->convertHistoryValue($fieldModel, $fieldChanges[$fieldName]['prevalue'], $recordId, $currencyCode);
            $current = $this->convertHistoryValue($fieldModel, $fieldChanges[$fieldName]['postvalue'], $recordId, $currencyCode);

            // A re-save can store the same value in another encoding; it is not a change for the customer.
            if ($previous === $current) {
                continue;
            }

            $changes[] = [
                'field' => $fieldName,
                'label' => decode_html(vtranslate($fieldModel->get('label'), $moduleModel->getName())),
                'type' => $this->isTextHistoryType($fieldModel) ? 'text' : Api_RecordData_Helper::getApiType($fieldModel),
                'previous' => $previous,
                'current' => $current,
            ];
        }

        return $changes;
    }

    /**
     * Converts a stored history value to its API value. Formatted and multi-line text is returned as plain text:
     * history rows keep the stored (HTML-encoded) text, which is not safe or readable as markup.
     *
     * @param Vtiger_Field_Model $fieldModel   Field
     * @param string             $value        Stored value of the history row
     * @param int                $recordId     Record id
     * @param string             $currencyCode Currency of money values of the record
     * @return mixed API value
     */
    protected function convertHistoryValue(Vtiger_Field_Model $fieldModel, string $value, int $recordId, string $currencyCode): mixed
    {
        if (!$this->isTextHistoryType($fieldModel)) {
            return Api_RecordData_Helper::convertValue($fieldModel, $value, $recordId, $currencyCode);
        }

        $text = Api_RecordData_Helper::convertToText(decode_html($value));

        return $text === '' ? null : $text;
    }

    /**
     * Tells whether history values of the field are returned as plain text: formatted text and multi-line text.
     *
     * @param Vtiger_Field_Model $fieldModel Field
     * @return bool True for html and text fields
     */
    protected function isTextHistoryType(Vtiger_Field_Model $fieldModel): bool
    {
        return in_array(Api_RecordData_Helper::getApiType($fieldModel), ['html', 'text'], true);
    }

    /**
     * Returns the author of a change: the CRM user, or the customer portal when the technical portal user saved it
     * (it may have been another contact of the organization, so no contact is named).
     *
     * @param int $userId       User who saved the change
     * @param int $portalUserId Technical portal user
     * @return array ['name', 'type' => user|portal]
     */
    protected function getAuthor(int $userId, int $portalUserId): array
    {
        if ($userId === $portalUserId) {
            return ['name' => '', 'type' => 'portal'];
        }

        return ['name' => decode_html(trim((string)getUserFullName($userId))), 'type' => 'user'];
    }
}
